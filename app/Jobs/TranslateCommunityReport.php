<?php

namespace App\Jobs;

use App\Models\ContentTranslation;
use App\Models\PoliceReport;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\Language\LanguageDetectionService;
use App\Services\Language\TranslationService;
use App\Support\CommunityReportTranslationFields;
use App\Support\SupportedLocale;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class TranslateCommunityReport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    public int $timeout = 240;

    public int $uniqueFor = 3600;

    public function __construct(public int $reportId, public bool $publicSummary = false, public ?string $targetLocale = null)
    {
        $this->onConnection('database');
    }

    public function uniqueId(): string
    {
        return 'community-report-translation:'.$this->reportId.($this->publicSummary ? ':public' : ':private').':'.($this->targetLocale ?? 'dispatch');
    }

    /**
     * Execute the job.
     */
    public function handle(
        TranslationService $translations,
        LanguageDetectionService $languageDetection,
        AiExecutionIdentityRegistry $identities,
    ): void {
        $identities->withinTranslationJob($this, function () use ($translations, $languageDetection): void {
            $this->translate($translations, $languageDetection);
        });
    }

    private function translate(TranslationService $translations, LanguageDetectionService $languageDetection): void
    {
        $report = PoliceReport::query()->whereKey($this->reportId)
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->whereNotNull('ai_processing_consent_at')
            ->first();
        if (! $report) {
            return;
        }
        if ($this->publicSummary && (! $report->is_public || $report->public_approved_at === null
            || ! filled($report->public_title) || ! filled($report->public_description))) {
            return;
        }
        $detectionHash = hash('sha256', $report->title."\n".$report->description);
        $detectedLocale = SupportedLocale::normalize($report->community_original_locale);
        if (! SupportedLocale::contains($detectedLocale)) {
            try {
                $detectedLocale = $languageDetection->detectCommunityReport($report->id, $detectionHash);
            } catch (Throwable $exception) {
                Log::notice('Community report language detection was unavailable.', [
                    'report_id' => $report->id,
                    'failure_category' => $exception instanceof AiProviderException ? $exception->category->value : 'unexpected',
                ]);

                if ($exception instanceof AiProviderException && $exception->retryable) {
                    throw $exception;
                }

                return;
            }
        }

        $report->refresh();
        if ($report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY || $report->ai_processing_consent_at === null
            || ! hash_equals($detectionHash, hash('sha256', $report->title."\n".$report->description))) {
            return;
        }
        $sourceLocale = $detectedLocale ?? $report->community_original_locale;
        if (! SupportedLocale::contains($sourceLocale)) {
            if ($this->targetLocale !== null && SupportedLocale::contains($this->targetLocale)) {
                foreach (CommunityReportTranslationFields::forReport($report, $this->publicSummary) as $field => $sourceText) {
                    $translation = ContentTranslation::query()->firstOrNew([
                        'content_type' => 'community_report', 'content_id' => $report->id,
                        'field' => $field, 'source_hash' => hash('sha256', $sourceText), 'target_locale' => $this->targetLocale,
                    ]);
                    if (in_array($translation->status, ['approved', 'needs_review'], true)
                        && filled($translation->translated_text ?? $translation->generated_translation)) {
                        continue;
                    }
                    $translation->fill([
                        'source_locale' => null,
                        'status' => 'failed',
                        'provider' => 'openai',
                        'generated_translation' => null,
                        'error_code' => 'source_language_unknown',
                    ])->save();
                }
            }

            Log::notice('Community report translation was not attempted because its source language could not be identified.', [
                'report_id' => $report->id,
                'target_locale' => $this->targetLocale,
            ]);

            return;
        }
        if ($detectedLocale !== null && $detectedLocale !== $report->community_original_locale) {
            $report->update(['community_original_locale' => $detectedLocale]);
        }

        if ($this->targetLocale === null) {
            foreach (SupportedLocale::CODES as $targetLocale) {
                if ($targetLocale !== $sourceLocale) {
                    self::dispatch($report->id, $this->publicSummary, $targetLocale)
                        ->onConnection('database');
                }
            }

            return;
        }

        if (! SupportedLocale::contains($this->targetLocale) || $this->targetLocale === $sourceLocale) {
            return;
        }

        $targetLocale = $this->targetLocale;
        $sourceFields = CommunityReportTranslationFields::forReport($report, $this->publicSummary);
        foreach ($sourceFields as $field => $sourceText) {
            $hash = hash('sha256', $sourceText);
            $translation = ContentTranslation::query()->firstOrCreate([
                'content_type' => 'community_report', 'content_id' => $report->id, 'field' => $field,
                'source_hash' => $hash, 'target_locale' => $targetLocale,
            ], [
                'source_locale' => $sourceLocale, 'status' => 'processing', 'provider' => 'openai',
            ]);
            if (in_array($translation->status, ['failed', 'pending'], true)) {
                $translation->update([
                    'status' => 'processing',
                    'generated_translation' => null,
                    'error_code' => null,
                ]);
                $translation->refresh();
            }
            if ($translation->status !== 'processing' || $translation->generated_translation !== null) {
                continue;
            }
            try {
                $generatedTranslation = $translations->translateCommunityReportField(
                    $report->id,
                    $field,
                    $sourceText,
                    $sourceLocale,
                    $targetLocale,
                );
            } catch (Throwable $exception) {
                $translation->update(['status' => 'failed', 'error_code' => 'translation_unavailable']);
                Log::notice('Community report translation was unavailable.', [
                    'translation_id' => $translation->id,
                    'failure_category' => $exception instanceof AiProviderException ? $exception->category->value : 'unexpected',
                ]);

                if ($exception instanceof AiProviderException && $exception->retryable) {
                    throw $exception;
                }

                continue;
            }

            $report->refresh();
            if ($report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY || $report->ai_processing_consent_at === null
                || ($this->publicSummary && (! $report->is_public || $report->public_approved_at === null))
                || ! hash_equals($hash, hash('sha256', (string) CommunityReportTranslationFields::value($report, $field)))) {
                $translation->update(['status' => 'failed', 'error_code' => 'translation_unavailable']);

                return;
            }
            $translation->update([
                'generated_translation' => $generatedTranslation,
                'status' => 'needs_review', 'error_code' => null,
            ]);
        }
    }
}
