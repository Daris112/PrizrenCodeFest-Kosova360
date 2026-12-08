<?php

namespace App\Support;

use App\Models\PoliceReport;

class CommunityReportTranslationFields
{
    private const DETAIL_KEYS = [
        'affected_road_users',
        'detail_observations',
        'area_affected',
        'problem_duration',
        'waste_type',
        'affected_area_size',
        'nearby_public_places',
        'water_problem_type',
        'facility_type',
        'service_type',
        'animal_safety_concern',
        'animal_location_context',
    ];

    /** @return array<string, string> */
    public static function forReport(PoliceReport $report, bool $publicSummary = false): array
    {
        $fields = $publicSummary
            ? ['public_title' => $report->public_title, 'public_description' => $report->public_description]
            : ['title' => $report->title, 'description' => $report->description];

        if ($publicSummary) {
            return array_filter($fields, static fn (mixed $value): bool => is_string($value) && trim($value) !== '');
        }

        $fields['additional_context'] = $report->additional_context;
        $categoryDetails = is_array($report->category_details) ? $report->category_details : [];
        foreach (self::DETAIL_KEYS as $key) {
            $value = $categoryDetails[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $fields['detail_'.$key] = $value;
            }
        }

        return array_filter($fields, static fn (mixed $value): bool => is_string($value) && trim($value) !== '');
    }

    public static function supports(string $field): bool
    {
        return in_array($field, ['title', 'description', 'public_title', 'public_description', 'additional_context'], true)
            || (str_starts_with($field, 'detail_') && in_array(substr($field, 7), self::DETAIL_KEYS, true));
    }

    public static function value(PoliceReport $report, string $field): ?string
    {
        if (in_array($field, ['title', 'description', 'public_title', 'public_description', 'additional_context'], true)) {
            $value = $report->{$field};

            return is_string($value) ? $value : null;
        }

        if (! str_starts_with($field, 'detail_') || ! self::supports($field)) {
            return null;
        }

        $details = is_array($report->category_details) ? $report->category_details : [];
        $value = $details[substr($field, 7)] ?? null;

        return is_string($value) ? $value : null;
    }
}
