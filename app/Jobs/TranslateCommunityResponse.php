<?php

namespace App\Jobs;

use App\Models\ContentTranslation;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\Language\TranslationService;
use App\Services\ReportResponseEmailService;
use App\Support\SupportedLocale;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class TranslateCommunityResponse implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $uniqueFor = 3600;

    public function __construct(public int $responseId, public string $sourceLocale)
    {
        $this->onConnection('database');
    }

    public function uniqueId(): string
    {
        return 'community-response-translation:'.$this->responseId.':'.$this->sourceLocale;
    }

    /**
     * Execute the job.
     */
    public function handle(TranslationService $translations, AiExecutionIdentityRegistry $identities): void
    {
        $identities->withinTranslationJob($this, function () use ($translations): void {
            $this->translate($translations);
        });
    }

    private function translate(TranslationService $translations): void
    {
        $response = PoliceReportUpdate::query()->with('policeReport.user')->find($this->responseId);
        $report = $response?->policeReport;
        if (! $response || ! $report || $report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY
            || $response->is_internal || $response->action !== 'status' || $response->new_status === null) {
            return;
        }
        $targetLocale = SupportedLocale::contains($report->user?->preferred_locale)
            ? $report->user->preferred_locale
            : 'en';
        if (! SupportedLocale::contains($this->sourceLocale) || $this->sourceLocale === $targetLocale) {
            app(ReportResponseEmailService::class)->queueFor($response);

            return;
        }
        if ($report->ai_processing_consent_at === null) {
            return;
        }

        $hash = hash('sha256', $response->description);
        $translation = ContentTranslation::query()->firstOrCreate([
            'content_type' => 'community_response', 'content_id' => $response->id,
            'field' => 'response', 'source_hash' => $hash, 'target_locale' => $targetLocale,
        ], ['source_locale' => $this->sourceLocale, 'status' => 'processing', 'provider' => 'openai']);
        if ($translation->status !== 'processing' || $translation->generated_translation !== null) {
            return;
        }

        try {
            $generatedTranslation = $translations->translateCommunityResponse(
                $response->id,
                $response->description,
                $this->sourceLocale,
                $targetLocale,
            );
        } catch (Throwable $exception) {
            $translation->update(['status' => 'failed', 'error_code' => 'translation_unavailable']);
            Log::notice('Community response translation was unavailable.', [
                'translation_id' => $translation->id,
                'failure_category' => $exception instanceof AiProviderException ? $exception->category->value : 'unexpected',
            ]);

            return;
        }

        $response->refresh();
        $report = $response->policeReport()->first();
        if ($report === null || $report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY
            || $report->ai_processing_consent_at === null || $response->is_internal
            || $response->action !== 'status' || $response->new_status === null
            || ! hash_equals($hash, hash('sha256', $response->description))) {
            $translation->update(['status' => 'failed', 'error_code' => 'translation_unavailable']);

            return;
        }
        $translation->update([
            'generated_translation' => $generatedTranslation,
            'status' => 'needs_review', 'error_code' => null,
        ]);
    }
}
