<?php

namespace App\Services\AI\Gateway;

use App\Jobs\DetectCommunityReportDuplicates;
use App\Jobs\TranslateCommunityReport;
use App\Jobs\TranslateCommunityResponse;
use App\Jobs\TranslatePoliceReportField;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

final class AiExecutionIdentityRegistry
{
    private ?AiExecutionIdentity $translationIdentity = null;

    private ?AiExecutionIdentity $policeTranslationIdentity = null;

    private ?AiExecutionIdentity $duplicateDetectionIdentity = null;

    public function forOperation(string $operation): ?AiExecutionIdentity
    {
        return match ($operation) {
            'language_translation' => $this->translationIdentity,
            'police_report_translation' => $this->policeTranslationIdentity,
            'community_duplicate_detection' => $this->duplicateDetectionIdentity,
            default => null,
        };
    }

    /** @template TReturn
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withinTranslationJob(object $job, Closure $callback): mixed
    {
        if (! in_array($job::class, [TranslateCommunityReport::class, TranslateCommunityResponse::class], true)) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        $previousIdentity = $this->translationIdentity;
        $this->translationIdentity = new AiExecutionIdentity(
            AiExecutionKind::QueuedJob,
            (string) Str::uuid(),
            'language_translation',
        );

        try {
            return $callback();
        } finally {
            $this->translationIdentity = $previousIdentity;
        }
    }

    /** @template TReturn
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withinPoliceTranslationJob(object $job, Closure $callback): mixed
    {
        $actorId = Auth::id();
        if ($job::class !== TranslatePoliceReportField::class || $actorId === null) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        $previousIdentity = $this->policeTranslationIdentity;
        $this->policeTranslationIdentity = new AiExecutionIdentity(
            AiExecutionKind::QueuedJob,
            (string) $actorId,
            'police_report_translation',
        );

        try {
            return $callback();
        } finally {
            $this->policeTranslationIdentity = $previousIdentity;
        }
    }

    /** @template TReturn
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withinDuplicateDetectionJob(object $job, Closure $callback): mixed
    {
        if (! $job instanceof DetectCommunityReportDuplicates) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        $previousIdentity = $this->duplicateDetectionIdentity;
        $this->duplicateDetectionIdentity = new AiExecutionIdentity(
            AiExecutionKind::QueuedJob,
            (string) Str::uuid(),
            'community_duplicate_detection',
        );

        try {
            return $callback();
        } finally {
            $this->duplicateDetectionIdentity = $previousIdentity;
        }
    }
}
