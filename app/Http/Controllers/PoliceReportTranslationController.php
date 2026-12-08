<?php

namespace App\Http\Controllers;

use App\Jobs\TranslatePoliceReportField;
use App\Models\ContentTranslation;
use App\Models\PoliceReport;
use App\Models\User;
use App\Services\AI\Gateway\AiProviderException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PoliceReportTranslationController extends Controller
{
    private const FIELDS = ['title', 'description', 'location_description', 'additional_context'];

    public function store(Request $request, PoliceReport $report): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['police_admin', 'police_staff'], true), 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        Gate::authorize('view', $report);

        $targetLocale = app()->getLocale();
        $supportedLocales = (array) config('police_translation.supported_locales', []);
        if (! in_array($targetLocale, $supportedLocales, true)
            || ! in_array($report->police_original_locale, $supportedLocales, true)) {
            return response()->json(['message' => __('police.translation.unavailable')], 503);
        }
        if ($report->police_original_locale === $targetLocale) {
            return response()->json(['message' => __('police.translation.same_language')], 409);
        }
        if ($report->police_ai_translation_consent_at === null) {
            return response()->json(['message' => __('police.translation.consent_required')], 409);
        }
        if (! (bool) config('police_translation.enabled') || ! (bool) config('police_translation.openai_enabled')) {
            return response()->json(['message' => __('police.translation.not_configured')], 503);
        }

        $fields = collect(self::FIELDS)
            ->mapWithKeys(fn (string $field): array => [$field => (string) ($report->{$field} ?? '')])
            ->filter(fn (string $text): bool => trim($text) !== '');
        abort_if($fields->isEmpty(), 422, __('police.translation.no_text'));

        $hashes = $fields->map(fn (string $text): string => hash('sha256', $text));
        $cachedRows = ContentTranslation::query()
            ->where('content_type', 'police_report')
            ->where('content_id', $report->id)
            ->where('target_locale', $targetLocale)
            ->whereIn('field', $fields->keys())
            ->where('status', 'approved')
            ->where('provider', 'openai')
            ->get()
            ->keyBy('field');
        $translations = [];
        $needsGeneration = false;
        foreach ($fields as $field => $text) {
            $translation = $cachedRows->get($field);
            if ($translation !== null && hash_equals($hashes[$field], $translation->source_hash)
                && filled($translation->translated_text)) {
                $translations[$field] = $translation->translated_text;
            } else {
                $needsGeneration = true;
            }
        }
        if (! $needsGeneration) {
            return response()->json(['translations' => $translations, 'target_locale' => $targetLocale, 'cached' => true]);
        }

        $generationKey = 'police-openai-translation:'.$report->id.':'.$targetLocale.':'.hash('sha256', $hashes->implode('|'));
        $sourceLocale = $report->police_original_locale;
        $lock = null;
        $rows = [];
        try {
            $lock = Cache::lock($generationKey, max(120, (int) config('ai.gateway.total_timeout', 55) * count($fields) + 30));
            if (! $lock->get()) {
                return response()->json(['message' => __('police.translation.processing')], 409);
            }

            $report->refresh();
            abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
            abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
            Gate::authorize('view', $report);
            abort_unless($report->police_ai_translation_consent_at !== null, 409, __('police.translation.consent_required'));
            abort_unless($report->police_original_locale === $sourceLocale && $sourceLocale !== $targetLocale, 409, __('police.translation.source_changed'));
            $consentTimestamp = $report->police_ai_translation_consent_at->toIso8601String();

            foreach ($fields as $field => $text) {
                abort_unless(hash_equals($hashes[$field], hash('sha256', (string) $report->{$field})), 409, __('police.translation.source_changed'));
                $row = ContentTranslation::query()->firstOrNew([
                    'content_type' => 'police_report',
                    'content_id' => $report->id,
                    'field' => $field,
                    'source_hash' => $hashes[$field],
                    'target_locale' => $targetLocale,
                ]);
                if ($row->status === 'approved' && $row->provider === 'openai' && filled($row->translated_text)) {
                    $translations[$field] = $row->translated_text;

                    continue;
                }

                $row->fill([
                    'source_locale' => $report->police_original_locale,
                    'status' => 'processing',
                    'provider' => 'openai',
                    'translated_text' => null,
                    'generated_translation' => null,
                    'error_code' => null,
                ])->save();
                $rows[$field] = $row;
                $translations[$field] = Bus::dispatchNow(new TranslatePoliceReportField(
                    $report->id,
                    $field,
                    $sourceLocale,
                    $targetLocale,
                ));
            }

            DB::transaction(function () use ($report, $rows, $translations, $hashes, $targetLocale, $consentTimestamp): void {
                $currentReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
                abort_unless($currentReport->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
                abort_if($currentReport->status === PoliceReport::STATUS_INVALID, 404);
                Gate::authorize('view', $currentReport);
                abort_unless($currentReport->police_ai_translation_consent_at !== null
                    && hash_equals($consentTimestamp, $currentReport->police_ai_translation_consent_at->toIso8601String()),
                    409,
                    __('police.translation.consent_required'));
                foreach ($rows as $field => $row) {
                    abort_unless(hash_equals($hashes[$field], hash('sha256', (string) $currentReport->{$field})), 409, __('police.translation.source_changed'));
                    $row->update([
                        'source_locale' => $currentReport->police_original_locale,
                        'target_locale' => $targetLocale,
                        'translated_text' => $translations[$field],
                        'generated_translation' => null,
                        'status' => 'approved',
                        'provider' => 'openai',
                        'approved_at' => now(),
                        'error_code' => null,
                    ]);
                }
            });

            return response()->json(['translations' => $translations, 'target_locale' => $targetLocale, 'cached' => false]);
        } catch (Throwable $exception) {
            foreach ($rows as $row) {
                ContentTranslation::query()->whereKey($row->id)->where('status', 'processing')->update([
                    'status' => 'failed',
                    'error_code' => 'translation_unavailable',
                ]);
            }

            if ($exception instanceof HttpExceptionInterface || $exception instanceof AuthorizationException) {
                $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 403;

                return response()->json(['message' => $exception->getMessage()], $status);
            }
            Log::notice('Police report translation was unavailable.', [
                'report_id' => $report->id,
                'target_locale' => $targetLocale,
                'failure_category' => $exception instanceof AiProviderException ? $exception->category->value : 'unexpected',
            ]);

            return response()->json(['message' => __('police.translation.unavailable')], 503);
        } finally {
            try {
                $lock?->release();
            } catch (Throwable $exception) {
                Log::notice('Police report translation lock release failed.', [
                    'report_id' => $report->id,
                    'exception' => $exception::class,
                ]);
            }
        }
    }

    public function grantConsent(Request $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        abort_unless($this->isReportOwner($request->user(), $report), 403);
        $request->validate(
            ['accept_translation_consent' => ['required', 'accepted']],
            ['accept_translation_consent.accepted' => __('police.translation.consent_grant_required')],
        );

        DB::transaction(function () use ($request, $report): void {
            $currentReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            abort_unless($currentReport->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
            abort_if($currentReport->status === PoliceReport::STATUS_INVALID, 404);
            abort_unless($this->isReportOwner($request->user(), $currentReport), 403);

            if ($currentReport->police_ai_translation_consent_at === null) {
                $currentReport->forceFill(['police_ai_translation_consent_at' => now()])->save();
            }
        });

        return back()->with('success', __('police.translation.consent_granted'));
    }

    public function revokeConsent(Request $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        abort_unless($this->userCanManageConsent($request->user(), $report), 403);
        $request->validate(
            ['confirm_revocation' => ['required', 'accepted']],
            ['confirm_revocation.accepted' => __('police.translation.confirm_revocation_required')],
        );

        DB::transaction(function () use ($request, $report): void {
            $currentReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            abort_unless($currentReport->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
            abort_if($currentReport->status === PoliceReport::STATUS_INVALID, 404);
            abort_unless($this->userCanManageConsent($request->user(), $currentReport), 403);

            $currentReport->forceFill(['police_ai_translation_consent_at' => null])->save();
        });

        return back()->with('success', __('police.translation.consent_revoked'));
    }

    private function userCanManageConsent(?User $user, PoliceReport $report): bool
    {
        if ($user === null) {
            return false;
        }

        $isAuthorizedPoliceStaff = in_array($user->role, ['police_admin', 'police_staff'], true)
            && Gate::forUser($user)->allows('view', $report);

        return $this->isReportOwner($user, $report) || $isAuthorizedPoliceStaff;
    }

    private function isReportOwner(?User $user, PoliceReport $report): bool
    {
        return $user !== null
            && ! $report->is_anonymous
            && (int) $report->user_id === (int) $user->id;
    }
}
