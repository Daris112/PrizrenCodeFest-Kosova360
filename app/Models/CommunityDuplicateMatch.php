<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityDuplicateMatch extends Model
{
    protected $fillable = [
        'municipality_id', 'report_id', 'candidate_report_id', 'group_id', 'category_score', 'text_score',
        'semantic_score', 'geographic_score', 'locality_score', 'temporal_score', 'details_score', 'overall_score',
        'distance_meters', 'similarity_level', 'explanation', 'ai_status', 'review_status',
        'reviewed_by', 'reviewed_at', 'review_reason',
        'warning_report_id', 'citizen_warned_at', 'citizen_proceeded_at',
    ];

    protected function casts(): array
    {
        return [
            'category_score' => 'float', 'text_score' => 'float', 'semantic_score' => 'float',
            'geographic_score' => 'float', 'locality_score' => 'float', 'temporal_score' => 'float', 'details_score' => 'float',
            'overall_score' => 'float', 'distance_meters' => 'integer', 'explanation' => 'array',
            'reviewed_at' => 'datetime',
            'citizen_warned_at' => 'datetime', 'citizen_proceeded_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(PoliceReport::class, 'report_id');
    }

    public function candidateReport(): BelongsTo
    {
        return $this->belongsTo(PoliceReport::class, 'candidate_report_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CommunityIssueGroup::class, 'group_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function warningReport(): BelongsTo
    {
        return $this->belongsTo(PoliceReport::class, 'warning_report_id');
    }
}
