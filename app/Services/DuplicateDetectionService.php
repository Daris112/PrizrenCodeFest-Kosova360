<?php

namespace App\Services;

use App\Models\CommunityCategory;
use App\Models\CommunityDuplicateMatch;
use App\Models\PoliceReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class DuplicateDetectionService
{
    public function __construct(
        private ReportSimilarityScoringService $scoring,
        private SemanticSimilarityService $semantic,
    ) {}

    public function detect(PoliceReport $report): void
    {
        if ($report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY || $report->municipality_id === null) {
            return;
        }

        $report->loadMissing(['communityCategory', 'locality']);
        $categorySlugs = $this->scoring->relatedCategorySlugs($report->communityCategory?->slug ?? '');
        $categoryIds = CommunityCategory::query()->whereIn('slug', $categorySlugs)->pluck('id');
        if ($categoryIds->isEmpty()) {
            return;
        }

        $candidateQuery = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->notInvalidated()
            ->where('municipality_id', $report->municipality_id)
            ->whereIn('community_category_id', $categoryIds)
            ->where('id', '!=', $report->id)
            ->where(function (Builder $query): void {
                $query->whereNotIn('status', [
                    PoliceReport::COMMUNITY_STATUS_RESOLVED,
                    PoliceReport::COMMUNITY_STATUS_CLOSED,
                    PoliceReport::COMMUNITY_STATUS_REJECTED,
                ])->orWhere('created_at', '>=', now()->subDays(max(1, (int) config('duplicate-detection.resolved_relevance_days', 90))));
            });
        $this->constrainCandidateRadius($candidateQuery, $report);

        $existingCandidateIds = CommunityDuplicateMatch::query()
            ->where('municipality_id', $report->municipality_id)
            ->where(fn (Builder $query) => $query->where('report_id', $report->id)->orWhere('candidate_report_id', $report->id))
            ->get(['report_id', 'candidate_report_id'])
            ->map(fn (CommunityDuplicateMatch $match): int => $match->report_id === $report->id ? $match->candidate_report_id : $match->report_id)
            ->all();
        $candidates = $candidateQuery->with(['communityCategory', 'locality'])
            ->latest('created_at')->limit(max(1, (int) config('duplicate-detection.candidate_limit', 100)))->get();
        if ($candidates->isEmpty()) {
            return;
        }

        $unreviewed = $candidates->reject(fn (PoliceReport $candidate): bool => in_array($candidate->id, $existingCandidateIds, true))
            ->map(function (PoliceReport $candidate) use ($report): array {
                $preliminary = $this->scoring->score($report, $candidate, null);

                return ['report' => $candidate, 'scoring' => $preliminary];
            })->filter(fn (array $candidate): bool => $candidate['scoring']['components']['category'] >= 0.6)
            ->sortByDesc(fn (array $candidate): float => $candidate['scoring']['score'])
            ->take(max(1, (int) config('duplicate-detection.semantic_candidate_limit', 5)))
            ->values();
        if ($unreviewed->isEmpty()) {
            return;
        }

        $semanticCandidates = $report->ai_processing_consent_at !== null
            ? $unreviewed->filter(fn (array $candidate): bool => $candidate['report']->ai_processing_consent_at !== null)->values()
            : collect();
        $semantic = $semanticCandidates->isNotEmpty()
            ? $this->semantic->compare($report, $semanticCandidates->pluck('report')->all())
            : ['scores' => [], 'status' => 'consent_not_given'];
        $semanticByReportId = [];
        foreach ($semanticCandidates as $index => $candidateData) {
            $semanticByReportId[$candidateData['report']->id] = [
                'score' => $semantic['scores'][$index] ?? null,
                'status' => $semantic['status'],
            ];
        }

        foreach ($unreviewed as $candidateData) {
            /** @var PoliceReport $candidate */
            $candidate = $candidateData['report'];
            $candidateSemantic = $semanticByReportId[$candidate->id] ?? [
                'score' => null,
                'status' => 'consent_not_given',
            ];
            $semanticScore = $candidateSemantic['score'];
            $result = $this->scoring->score($report, $candidate, $semanticScore);
            if ($result['score'] < (float) config('duplicate-detection.minimum_score', 0.3)) {
                continue;
            }
            [$firstId, $secondId] = $this->orderedPair($report->id, $candidate->id);
            $signals = $result['components'];
            $explanation = [
                'reasons' => $result['reasons'],
                'signals' => $signals,
                'used_signals' => $result['used'],
                'method' => $semanticScore === null ? 'deterministic_fallback' : 'semantic_and_deterministic',
                'score_kind' => 'similarity_index',
            ];
            CommunityDuplicateMatch::query()->insertOrIgnore([
                'municipality_id' => $report->municipality_id,
                'report_id' => $firstId,
                'candidate_report_id' => $secondId,
                'category_score' => $signals['category'] ?? 0,
                'text_score' => $signals['text'] ?? 0,
                'semantic_score' => $signals['semantic'],
                'geographic_score' => $signals['geographic'],
                'locality_score' => $signals['locality'],
                'temporal_score' => $signals['temporal'] ?? 0,
                'details_score' => $signals['details'] ?? 0,
                'overall_score' => $result['score'],
                'distance_meters' => $result['distance_meters'],
                'similarity_level' => $result['level'],
                'explanation' => json_encode($explanation, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'ai_status' => $candidateSemantic['status'],
                'review_status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        Cache::forget('duplicate-intelligence:municipality:'.$report->municipality_id);
        Cache::forget('duplicate-intelligence:global');
        Cache::add('analytics:report-version', 1);
        Cache::increment('analytics:report-version');
    }

    /** @param array<string, mixed> $input
     * @return list<array<string, mixed>>
     */
    /** @param array<string, mixed> $input
     * @return list<array<string, mixed>>
     */
    public function publicSuggestions(array $input, bool $useAi = true): array
    {
        return $this->publicSuggestionResults($input, $useAi)['suggestions'];
    }

    /** @param array<string, mixed> $input
     * @return array{suggestions: list<array<string, mixed>>, check_token: string}
     */
    public function submissionCheck(array $input, User $citizen, bool $useAi): array
    {
        $results = $this->publicSuggestionResults($input, $useAi, $citizen);
        $tokenPayload = [
            'user_id' => $citizen->id,
            'input_hash' => $this->submissionInputHash($input),
            'issued_at' => now()->timestamp,
            'matches' => $results['matches'],
        ];

        return [
            'suggestions' => $results['suggestions'],
            'check_token' => Crypt::encryptString(json_encode($tokenPayload, JSON_THROW_ON_ERROR)),
            'ai_status' => $results['ai_status'],
        ];
    }

    /** @param array<string, mixed> $input
     * @return array<int, array<string, mixed>>|null
     */
    public function verifySubmissionCheck(string $token, array $input, User $citizen): ?array
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($payload)
            || (int) ($payload['user_id'] ?? 0) !== $citizen->id
            || ! hash_equals((string) ($payload['input_hash'] ?? ''), $this->submissionInputHash($input))
            || (int) ($payload['issued_at'] ?? 0) < now()->subMinutes(15)->timestamp
            || (int) ($payload['issued_at'] ?? 0) > now()->addMinute()->timestamp
            || ! is_array($payload['matches'] ?? null)) {
            return null;
        }

        return $payload['matches'];
    }

    /** @param array<string, mixed> $input
     * @return array{suggestions: list<array<string, mixed>>, matches: list<array<string, mixed>>}
     */
    private function publicSuggestionResults(array $input, bool $useAi, ?User $viewer = null): array
    {
        $category = CommunityCategory::query()->findOrFail((int) $input['community_category_id']);
        $source = new PoliceReport([
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => (int) $input['municipality_id'],
            'community_category_id' => $category->id,
            'title' => (string) ($input['title'] ?? ''),
            'description' => (string) ($input['description'] ?? ''),
            'locality_text' => $input['locality_text'] ?? null,
            'street_name' => $input['street_name'] ?? null,
            'latitude' => $input['latitude'] ?? null,
            'longitude' => $input['longitude'] ?? null,
            'created_at' => now(),
        ]);
        $source->setRelation('communityCategory', $category);
        $categoryIds = CommunityCategory::query()->whereIn('slug', $this->scoring->relatedCategorySlugs($category->slug))->pluck('id');
        $candidates = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->notInvalidated()
            ->where('municipality_id', $source->municipality_id)
            ->whereIn('community_category_id', $categoryIds)
            ->where(function (Builder $visibility) use ($viewer): void {
                $visibility->where(function (Builder $public): void {
                    $public->where('is_public', true)
                        ->whereNotNull('public_approved_at')
                        ->whereNotNull('public_title')
                        ->whereNotNull('public_description')
                        ->whereIn('status', [
                            PoliceReport::COMMUNITY_STATUS_RESOLVED,
                            PoliceReport::COMMUNITY_STATUS_CLOSED,
                            PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
                            PoliceReport::COMMUNITY_STATUS_RECEIVED,
                            PoliceReport::COMMUNITY_STATUS_REVIEW,
                        ]);
                })->when($viewer !== null, fn (Builder $query) => $query->orWhere('user_id', $viewer->id));
            })
            ->with(['communityCategory', 'municipalityRecord', 'locality'])
            ->latest('created_at')->limit(60)->get();
        $preselected = $candidates->map(function (PoliceReport $candidate) use ($source, $viewer): array {
            $isPubliclyVisible = $candidate->is_public
                && $candidate->public_approved_at !== null
                && filled($candidate->public_title)
                && filled($candidate->public_description);
            $isOwnedByViewer = $viewer !== null && $candidate->user_id === $viewer->id;
            if (! $isPubliclyVisible && ! $isOwnedByViewer) {
                return [];
            }

            $publicCopy = $candidate->replicate();
            if ($isPubliclyVisible) {
                $publicCopy->title = (string) $candidate->public_title;
                $publicCopy->description = (string) $candidate->public_description;
                $publicCopy->locality_text = $candidate->public_location_description;
            }
            $publicCopy->street_name = null;
            $publicCopy->municipality_locality_id = null;
            $publicCopy->latitude = null;
            $publicCopy->longitude = null;
            $publicCopy->additional_context = null;
            $publicCopy->category_details = null;
            $publicCopy->setRelation('locality', null);
            $publicCopy->setRelation('communityCategory', $candidate->communityCategory);

            return [
                'report' => $publicCopy,
                'record' => $candidate,
                'is_public' => $isPubliclyVisible,
                'score' => $this->scoring->score($source, $publicCopy, null),
            ];
        })->filter(fn (array $candidate): bool => $candidate !== [] && $candidate['score']['components']['category'] >= 0.6)
            ->sortByDesc(fn (array $candidate): float => $candidate['score']['score'])->take(3)->values();
        if ($preselected->isEmpty()) {
            return ['suggestions' => [], 'matches' => [], 'ai_status' => $useAi ? 'consent_not_given' : 'not_requested'];
        }

        $semantic = $useAi
            ? $this->semantic->compare($source, $preselected->pluck('report')->all())
            : ['scores' => [], 'status' => 'not_requested'];
        $suggestions = [];
        $matches = [];
        foreach ($preselected as $index => $item) {
            /** @var PoliceReport $candidate */
            $candidate = $item['report'];
            $publicRecord = $item['record'];
            $isPublic = $item['is_public'];
            $score = $this->scoring->score($source, $candidate, $semantic['scores'][$index] ?? null);
            if ($score['score'] < (float) config('duplicate-detection.minimum_score', 0.3)) {
                continue;
            }
            $suggestions[] = [
                'reference' => $publicRecord->reference,
                'title' => $candidate->title,
                'review_label' => __('duplicate_intelligence.review_existing'),
                'category' => $candidate->communityCategory?->nameFor(app()->getLocale()),
                'municipality' => $candidate->municipalityRecord?->nameFor(app()->getLocale()),
                'locality' => $candidate->locality_text,
                'created_at' => $publicRecord->created_at?->translatedFormat('M j, Y'),
                'status' => __('community.status.'.$publicRecord->status),
                'level' => $score['level'],
                'similarity_label' => __('duplicate_intelligence.level.'.$score['level']),
                'reasons' => array_map(fn (string $reason): string => __('duplicate_intelligence.reason.'.$reason), $score['reasons']),
                'url' => $isPublic
                    ? route('community.public-report', $publicRecord)
                    : route('community.reports.show', $publicRecord),
            ];
            $matches[] = [
                'candidate_report_id' => $publicRecord->id,
                'overall_score' => $score['score'],
                'category_score' => $score['components']['category'] ?? 0,
                'text_score' => $score['components']['text'] ?? 0,
                'semantic_score' => $score['components']['semantic'],
                'geographic_score' => $score['components']['geographic'],
                'locality_score' => $score['components']['locality'],
                'temporal_score' => $score['components']['temporal'] ?? 0,
                'details_score' => $score['components']['details'] ?? 0,
                'distance_meters' => $score['distance_meters'],
                'similarity_level' => $score['level'],
                'explanation' => [
                    'reasons' => $score['reasons'],
                    'signals' => $score['components'],
                    'used_signals' => $score['used'],
                    'method' => $useAi && $semantic['status'] === 'completed' ? 'semantic_and_deterministic' : 'deterministic_fallback',
                    'score_kind' => 'similarity_index',
                ],
                'ai_status' => $semantic['status'],
            ];
        }

        return ['suggestions' => $suggestions, 'matches' => $matches, 'ai_status' => $semantic['status']];
    }

    /** @param array<string, mixed> $input */
    private function submissionInputHash(array $input): string
    {
        $normalized = [
            'community_category_id' => (int) ($input['community_category_id'] ?? 0),
            'municipality_id' => (int) ($input['municipality_id'] ?? 0),
            'title' => trim((string) ($input['title'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'locality_text' => trim((string) ($input['locality_text'] ?? '')),
            'street_name' => trim((string) ($input['street_name'] ?? '')),
            'latitude' => filled($input['latitude'] ?? null) ? number_format((float) $input['latitude'], 7, '.', '') : null,
            'longitude' => filled($input['longitude'] ?? null) ? number_format((float) $input['longitude'], 7, '.', '') : null,
        ];

        return hash('sha256', json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private function constrainCandidateRadius(Builder $query, PoliceReport $source): void
    {
        if ($source->latitude === null || $source->longitude === null
            || (float) $source->latitude < -90 || (float) $source->latitude > 90
            || (float) $source->longitude < -180 || (float) $source->longitude > 180) {
            return;
        }
        $radius = max(100, (int) config('duplicate-detection.candidate_radius_meters', 1500));
        $latitudeDelta = $radius / 111000;
        $longitudeDelta = $radius / max(1000, 111000 * cos(deg2rad((float) $source->latitude)));
        $query->where(function (Builder $bounded) use ($source, $latitudeDelta, $longitudeDelta): void {
            $bounded->whereNull('latitude')->orWhereNull('longitude')->orWhere(function (Builder $coordinates) use ($source, $latitudeDelta, $longitudeDelta): void {
                $coordinates->whereBetween('latitude', [(float) $source->latitude - $latitudeDelta, (float) $source->latitude + $latitudeDelta])
                    ->whereBetween('longitude', [(float) $source->longitude - $longitudeDelta, (float) $source->longitude + $longitudeDelta]);
            });
        });
    }

    /** @return array{int, int} */
    private function orderedPair(int $firstId, int $secondId): array
    {
        return $firstId < $secondId ? [$firstId, $secondId] : [$secondId, $firstId];
    }
}
