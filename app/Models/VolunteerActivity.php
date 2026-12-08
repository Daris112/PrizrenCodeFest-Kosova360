<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VolunteerActivity extends Model
{
    public const CATEGORIES = [
        'environment',
        'tree_planting',
        'community_support',
        'education',
        'youth',
        'awareness',
        'culture',
        'community_event',
    ];

    protected $fillable = [
        'organizer_user_id',
        'municipality_id',
        'title',
        'slug',
        'description',
        'category',
        'location',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'max_participants',
        'required_skills',
        'participation_requirements',
        'safety_information',
        'minimum_age',
        'adult_supervision_required',
        'registration_deadline',
        'cover_path',
        'status',
        'approved_by_user_id',
        'approved_at',
        'volunteer_reward_enabled',
        'volunteer_reward_points',
        'volunteer_reward_description',
        'volunteer_reward_conditions',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'approved_at' => 'datetime',
            'adult_supervision_required' => 'boolean',
            'volunteer_reward_enabled' => 'boolean',
            'volunteer_reward_points' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('approved_at');
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_user_id');
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(VolunteerRegistration::class);
    }

    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(CommunityCampaign::class, 'campaign_activities')->withTimestamps();
    }

    public function updates(): HasMany
    {
        return $this->hasMany(VolunteerActivityUpdate::class);
    }
}
