<?php

return [
    'ai_enabled' => (bool) env('AI_DUPLICATE_MATCHING_ENABLED', true),
    'candidate_limit' => (int) env('DUPLICATE_CANDIDATE_LIMIT', 100),
    'semantic_candidate_limit' => (int) env('DUPLICATE_SEMANTIC_CANDIDATE_LIMIT', 5),
    'minimum_score' => (float) env('DUPLICATE_MINIMUM_SCORE', 0.3),
    'relevance_days' => (int) env('DUPLICATE_RELEVANCE_DAYS', 365),
    'resolved_relevance_days' => (int) env('DUPLICATE_RESOLVED_RELEVANCE_DAYS', 90),
    'default_proximity_meters' => (int) env('DUPLICATE_DEFAULT_PROXIMITY_METERS', 150),
    'candidate_radius_meters' => (int) env('DUPLICATE_CANDIDATE_RADIUS_METERS', 1500),
    'proximity_meters' => [
        'roads-transportation' => 150,
        'damaged-roads' => 150,
        'street-lighting-electricity' => 100,
        'broken-streetlights' => 100,
        'waste-cleanliness' => 300,
        'waste-dumping' => 300,
        'water-sewage' => 250,
        'water-supply' => 250,
        'sewage-drainage' => 250,
        'environment-nature' => 800,
        'environmental' => 800,
    ],
];
