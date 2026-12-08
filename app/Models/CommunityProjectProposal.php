<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityProjectProposal extends Model
{
    public const STATUSES = [
        'draft',
        'submitted',
        'under_review',
        'information_requested',
        'approved',
        'rejected',
        'in_progress',
        'completed',
    ];

    protected $fillable = [
        'proposer_user_id',
        'municipality_id',
        'municipality_locality_id',
        'title',
        'slug',
        'description',
        'category',
        'goals',
        'expected_benefits',
        'estimated_timeline',
        'photo_path',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', ['approved', 'in_progress', 'completed']);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposer_user_id');
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(MunicipalityLocality::class, 'municipality_locality_id');
    }

    public function supporters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_supporters')->withTimestamps();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ProjectStatusHistory::class);
    }

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(ProjectProgressUpdate::class);
    }
}
