<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityIssueGroup extends Model
{
    protected $fillable = ['municipality_id', 'community_category_id', 'title', 'locality_text', 'status', 'created_by', 'updated_by'];

    public function scopeForMunicipality(Builder $query, int $municipalityId): Builder
    {
        return $query->where('municipality_id', $municipalityId);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CommunityCategory::class, 'community_category_id');
    }

    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(PoliceReport::class, 'community_issue_group_reports', 'group_id', 'police_report_id')
            ->where('police_reports.report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->whereColumn('police_reports.municipality_id', 'community_issue_groups.municipality_id')
            ->withPivot(['added_by'])->withTimestamps();
    }

    public function audits(): HasMany
    {
        return $this->hasMany(CommunityDuplicateAudit::class, 'group_id')->latest('created_at');
    }
}
