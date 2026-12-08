<?php

namespace App\Services;

use App\Models\PoliceReport;
use Illuminate\Support\Str;

class ReportSimilarityScoringService
{
    private const CATEGORY_FAMILIES = [
        'roads-transportation' => 'roads', 'damaged-roads' => 'roads',
        'street-lighting-electricity' => 'lighting', 'broken-streetlights' => 'lighting',
        'waste-cleanliness' => 'waste', 'waste-dumping' => 'waste',
        'water-sewage' => 'water', 'water-supply' => 'water', 'sewage-drainage' => 'water',
        'parks-public-spaces' => 'parks', 'parks-playgrounds' => 'parks', 'public-space' => 'parks',
        'buildings-infrastructure' => 'infrastructure', 'public-infrastructure' => 'infrastructure',
        'environment-nature' => 'environment', 'environmental' => 'environment',
        'public-services' => 'services', 'other-municipal' => 'services',
        'animals-welfare' => 'animals', 'other-community' => 'other',
    ];

    /** @return array{components: array<string, float|null>, score: float, level: string, distance_meters: int|null, reasons: list<string>, used: list<string>} */
    public function score(PoliceReport $source, PoliceReport $candidate, ?float $semanticScore): array
    {
        $components = [
            'category' => $this->categorySimilarity($source, $candidate),
            'text' => $this->textSimilarity($source, $candidate),
            'semantic' => $semanticScore,
            'geographic' => null,
            'locality' => $this->localitySimilarity($source, $candidate),
            'temporal' => $this->temporalSimilarity($source, $candidate),
            'details' => $this->categoryDetailsSimilarity($source, $candidate),
        ];
        $distance = $this->distanceMeters($source, $candidate);
        if ($distance !== null) {
            $threshold = $this->proximityThreshold($source);
            $components['geographic'] = max(0, 1 - ($distance / max(1, $threshold)));
        }

        $weights = [
            'category' => 0.2,
            'text' => $semanticScore === null ? 0.47 : 0.18,
            'semantic' => 0.34,
            'geographic' => 0.16,
            'locality' => 0.08,
            'temporal' => 0.04,
            'details' => 0.10,
        ];
        $availableWeight = 0.0;
        $weightedScore = 0.0;
        foreach ($components as $name => $value) {
            if ($value === null) {
                continue;
            }
            $availableWeight += $weights[$name];
            $weightedScore += $value * $weights[$name];
        }
        $score = $availableWeight > 0 ? $weightedScore / $availableWeight : 0.0;
        $level = match (true) {
            $score >= 0.72 => 'high',
            $score >= 0.48 => 'medium',
            default => 'low',
        };
        $reasons = [];
        if ($components['category'] >= 0.99) {
            $reasons[] = 'same_category';
        } elseif ($components['category'] >= 0.6) {
            $reasons[] = 'related_category';
        }
        if ($components['semantic'] !== null && $components['semantic'] >= 0.68) {
            $reasons[] = 'similar_meaning';
        } elseif ($components['text'] >= 0.35) {
            $reasons[] = 'similar_words';
        }
        if ($components['locality'] !== null && $components['locality'] >= 0.7) {
            $reasons[] = 'same_locality';
        }
        if ($distance !== null && $distance <= $this->proximityThreshold($source)) {
            $reasons[] = 'nearby_coordinates';
        }
        if ($distance === null) {
            $reasons[] = 'geography_unavailable';
        }
        if ($components['temporal'] >= 0.7) {
            $reasons[] = 'recent_or_active';
        }
        if ($components['temporal'] < 0.3) {
            $reasons[] = 'older_or_resolved';
        }
        if ($components['details'] !== null && $components['details'] >= 0.65) {
            $reasons[] = 'similar_details';
        }

        return [
            'components' => $components,
            'score' => round($score, 4),
            'level' => $level,
            'distance_meters' => $distance,
            'reasons' => $reasons,
            'used' => array_keys(array_filter($components, fn (?float $value): bool => $value !== null)),
        ];
    }

    /** @return list<string> */
    public function relatedCategorySlugs(string $slug): array
    {
        $family = self::CATEGORY_FAMILIES[$slug] ?? $slug;

        return array_keys(array_filter(self::CATEGORY_FAMILIES, fn (string $candidateFamily): bool => $candidateFamily === $family));
    }

    public function textSimilarity(PoliceReport $source, PoliceReport $candidate): float
    {
        $first = $this->normalize($source->title.' '.$source->description);
        $second = $this->normalize($candidate->title.' '.$candidate->description);
        if ($first === '' || $second === '') {
            return 0.0;
        }
        $firstTokens = array_unique(explode(' ', $first));
        $secondTokens = array_unique(explode(' ', $second));
        $union = array_unique([...$firstTokens, ...$secondTokens]);
        $jaccard = count($union) === 0 ? 0.0 : count(array_intersect($firstTokens, $secondTokens)) / count($union);
        similar_text($first, $second, $percent);

        return min(1, (0.75 * $jaccard) + (0.25 * ($percent / 100)));
    }

    private function categorySimilarity(PoliceReport $source, PoliceReport $candidate): float
    {
        if ($source->community_category_id === $candidate->community_category_id) {
            return 1.0;
        }
        $first = self::CATEGORY_FAMILIES[$source->communityCategory?->slug ?? ''] ?? null;
        $second = self::CATEGORY_FAMILIES[$candidate->communityCategory?->slug ?? ''] ?? null;

        return $first !== null && $first === $second ? 0.68 : 0.0;
    }

    private function localitySimilarity(PoliceReport $source, PoliceReport $candidate): ?float
    {
        if ($source->municipality_locality_id !== null && $source->municipality_locality_id === $candidate->municipality_locality_id) {
            return 1.0;
        }
        $first = $this->normalize(implode(' ', array_filter([
            $source->locality?->name, $source->locality_text, $source->street_name,
        ])));
        $second = $this->normalize(implode(' ', array_filter([
            $candidate->locality?->name, $candidate->locality_text, $candidate->street_name,
        ])));
        if ($first === '' || $second === '') {
            return null;
        }
        if ($first === $second) {
            return 1.0;
        }
        $firstTokens = array_unique(explode(' ', $first));
        $secondTokens = array_unique(explode(' ', $second));
        $union = array_unique([...$firstTokens, ...$secondTokens]);

        return count($union) === 0 ? 0 : count(array_intersect($firstTokens, $secondTokens)) / count($union);
    }

    private function temporalSimilarity(PoliceReport $source, PoliceReport $candidate): float
    {
        $sourceCreatedAt = $source->created_at ?? now();
        $candidateCreatedAt = $candidate->created_at ?? now();
        $ageDays = abs($sourceCreatedAt->diffInDays($candidateCreatedAt));
        $candidateResolved = in_array($candidate->status, [
            PoliceReport::COMMUNITY_STATUS_RESOLVED,
            PoliceReport::COMMUNITY_STATUS_CLOSED,
            PoliceReport::COMMUNITY_STATUS_REJECTED,
        ], true);
        $decay = max(0.15, 1 - ($ageDays / max(1, (int) config('duplicate-detection.relevance_days', 365))));

        return $candidateResolved ? $decay * 0.55 : $decay;
    }

    private function categoryDetailsSimilarity(PoliceReport $source, PoliceReport $candidate): ?float
    {
        $firstDetails = is_array($source->category_details) ? $source->category_details : [];
        $secondDetails = is_array($candidate->category_details) ? $candidate->category_details : [];
        $keys = array_intersect(array_keys($firstDetails), array_keys($secondDetails));
        $scores = [];
        foreach ($keys as $key) {
            if (in_array($key, ['problem_ongoing', 'road_blocked', 'nearby_properties_affected', 'area_accessible', 'safety_concern'], true)) {
                $scores[] = (bool) $firstDetails[$key] === (bool) $secondDetails[$key] ? 1.0 : 0.0;

                continue;
            }
            $first = $this->normalize((string) ($firstDetails[$key] ?? ''));
            $second = $this->normalize((string) ($secondDetails[$key] ?? ''));
            if ($first === '' || $second === '') {
                continue;
            }
            $firstTokens = array_unique(explode(' ', $first));
            $secondTokens = array_unique(explode(' ', $second));
            $union = array_unique([...$firstTokens, ...$secondTokens]);
            $scores[] = count($union) === 0 ? 0.0 : count(array_intersect($firstTokens, $secondTokens)) / count($union);
        }

        return $scores === [] ? null : array_sum($scores) / count($scores);
    }

    private function distanceMeters(PoliceReport $source, PoliceReport $candidate): ?int
    {
        if (! $this->hasValidCoordinates($source) || ! $this->hasValidCoordinates($candidate)) {
            return null;
        }
        $earthRadius = 6371000;
        $lat1 = deg2rad((float) $source->latitude);
        $lat2 = deg2rad((float) $candidate->latitude);
        $latDelta = deg2rad((float) $candidate->latitude - (float) $source->latitude);
        $lngDelta = deg2rad((float) $candidate->longitude - (float) $source->longitude);
        $a = sin($latDelta / 2) ** 2 + cos($lat1) * cos($lat2) * sin($lngDelta / 2) ** 2;

        return (int) round($earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a))));
    }

    private function hasValidCoordinates(PoliceReport $report): bool
    {
        return $report->latitude !== null && $report->longitude !== null
            && (float) $report->latitude >= -90 && (float) $report->latitude <= 90
            && (float) $report->longitude >= -180 && (float) $report->longitude <= 180;
    }

    private function proximityThreshold(PoliceReport $report): int
    {
        $slug = $report->communityCategory?->slug ?? '';

        return max(25, (int) config('duplicate-detection.proximity_meters.'.$slug, config('duplicate-detection.default_proximity_meters', 150)));
    }

    private function normalize(string $text): string
    {
        $text = Str::ascii(mb_strtolower(trim($text)));
        $text = preg_replace('/[^a-z0-9]+/u', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
