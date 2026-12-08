<?php

namespace App\Services;

use App\Models\PoliceReport;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SemanticSimilarityService
{
    public function __construct(private AiAuthorizationService $authorization, private AiGateway $gateway) {}

    /** @param list<PoliceReport> $candidates
     * @return array{scores: array<int, float>, status: string}
     */
    public function compare(PoliceReport $source, array $candidates): array
    {
        if ($candidates === [] || ! config('ai.enabled') || ! config('duplicate-detection.ai_enabled')
            || ! filled(config('ai.openai.api_key'))) {
            return ['scores' => [], 'status' => 'unavailable'];
        }

        if (! $source->exists || $source->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY
            || $source->ai_processing_consent_at === null || $source->municipality_id === null) {
            return ['scores' => [], 'status' => 'consent_not_given'];
        }

        $candidateIds = collect($candidates)
            ->filter(fn (PoliceReport $candidate): bool => $candidate->exists
                && $candidate->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
                && $candidate->ai_processing_consent_at !== null
                && (int) $candidate->municipality_id === (int) $source->municipality_id)
            ->map(fn (PoliceReport $candidate): int => (int) $candidate->id)
            ->unique()->take(5)->values()->all();
        if ($candidateIds === []) {
            return ['scores' => [], 'status' => 'consent_not_given'];
        }

        $freshReports = PoliceReport::query()->whereIn('id', [$source->id, ...$candidateIds])
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('municipality_id', $source->municipality_id)
            ->whereNotNull('ai_processing_consent_at')
            ->with('communityCategory:id,slug')->get()->keyBy('id');
        $freshSource = $freshReports->get($source->id);
        if ($freshSource === null) {
            return ['scores' => [], 'status' => 'consent_not_given'];
        }

        $availableIds = [];
        foreach ($candidateIds as $id) {
            if ($freshReports->has($id)) {
                $availableIds[] = $id;
            }
        }
        if ($availableIds === []) {
            return ['scores' => [], 'status' => 'consent_not_given'];
        }

        $scores = [];
        $uncachedIds = [];
        $temporarilyUnavailable = false;
        foreach ($availableIds as $id) {
            $candidate = $freshReports->get($id);
            $cacheKey = $this->cacheKey($freshSource, $candidate);
            $cachedScore = Cache::get($cacheKey);
            if (is_int($cachedScore) || is_float($cachedScore)) {
                $candidatePosition = array_search($id, array_map(static fn (PoliceReport $item): int => (int) $item->id, $candidates), true);
                if ($candidatePosition !== false) {
                    $scores[$candidatePosition] = (float) $cachedScore;
                }

                continue;
            }
            if (is_array($cachedScore) && ($cachedScore['no_score'] ?? false) === true) {
                continue;
            }
            if (Cache::has($this->failureCacheKey($cacheKey))) {
                $temporarilyUnavailable = true;

                continue;
            }
            $uncachedIds[] = $id;
        }

        if ($uncachedIds === []) {
            return ['scores' => $scores, 'status' => $temporarilyUnavailable ? 'unavailable' : 'completed'];
        }

        try {
            $request = new AiRequest($this->authorization->forDuplicateDetection((int) $freshSource->id, $uncachedIds));
            $response = $this->gateway->generate($request);
            $matches = $response->structuredContent['matches'] ?? null;
            if (! is_array($matches)) {
                $this->cacheFailedPairs($freshSource, $freshReports, $uncachedIds);

                return ['scores' => [], 'status' => 'invalid_response'];
            }

            $validated = [];
            foreach ($matches as $match) {
                if (! is_array($match) || ! is_int($match['index'] ?? null)
                    || ! is_numeric($match['similarity'] ?? null)) {
                    $this->cacheFailedPairs($freshSource, $freshReports, $uncachedIds);

                    return ['scores' => [], 'status' => 'invalid_response'];
                }
                $position = $match['index'];
                $similarity = (float) $match['similarity'];
                if (! array_key_exists($position, $uncachedIds) || ! is_finite($similarity)
                    || $similarity < 0 || $similarity > 1 || array_key_exists($position, $validated)) {
                    $this->cacheFailedPairs($freshSource, $freshReports, $uncachedIds);

                    return ['scores' => [], 'status' => 'invalid_response'];
                }
                $validated[$position] = $similarity;
            }

            foreach ($validated as $position => $similarity) {
                $candidateId = $uncachedIds[$position];
                $candidate = $freshReports->get($candidateId);
                $candidatePosition = array_search($candidateId, array_map(static fn (PoliceReport $item): int => (int) $item->id, $candidates), true);
                if ($candidatePosition === false) {
                    continue;
                }
                Cache::put($this->cacheKey($freshSource, $candidate), $similarity, now()->addDays(30));
                $scores[$candidatePosition] = $similarity;
            }
            foreach ($uncachedIds as $position => $candidateId) {
                if (! array_key_exists($position, $validated)) {
                    Cache::put($this->cacheKey($freshSource, $freshReports->get($candidateId)), ['no_score' => true], now()->addDays(30));
                }
            }

            return ['scores' => $scores, 'status' => $temporarilyUnavailable ? 'unavailable' : 'completed'];
        } catch (AiProviderException $exception) {
            $this->cacheFailedPairs($freshSource, $freshReports, $uncachedIds);
            if ($exception->category === AiFailureCategory::PolicyDenied) {
                return ['scores' => [], 'status' => 'consent_not_given'];
            }
            Log::notice('Community duplicate semantic analysis failed.', ['failure_category' => $exception->category->value]);

            return ['scores' => [], 'status' => $exception->category === AiFailureCategory::RateLimited ? 'rate_limited' : 'unavailable'];
        } catch (Throwable $exception) {
            $this->cacheFailedPairs($freshSource, $freshReports, $uncachedIds);
            Log::notice('Community duplicate semantic analysis failed.', ['exception' => $exception::class]);

            return ['scores' => [], 'status' => 'unavailable'];
        }
    }

    private function cacheKey(PoliceReport $source, PoliceReport $candidate): string
    {
        $sourceHash = hash('sha256', $source->title."\n".$source->description.'|'.$source->community_category_id);
        $candidateHash = hash('sha256', $candidate->title."\n".$candidate->description.'|'.$candidate->community_category_id);
        $pair = [(int) $source->id, $sourceHash, (int) $candidate->id, $candidateHash];
        sort($pair);

        return 'duplicate-semantic:'.hash('sha256', json_encode($pair, JSON_THROW_ON_ERROR));
    }

    private function failureCacheKey(string $cacheKey): string
    {
        return $cacheKey.':temporary-failure';
    }

    /** @param list<int> $candidateIds */
    private function cacheFailedPairs(PoliceReport $source, Collection $reports, array $candidateIds): void
    {
        foreach ($candidateIds as $candidateId) {
            $candidate = $reports->get($candidateId);
            if ($candidate instanceof PoliceReport) {
                Cache::put($this->failureCacheKey($this->cacheKey($source, $candidate)), true, now()->addMinutes(5));
            }
        }
    }
}
