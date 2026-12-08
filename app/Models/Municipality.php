<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Municipality extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'name_sq',
        'name_sr',
        'name_en',
        'name_bs',
        'name_tr',
        'name_rom',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function administrators(): HasMany
    {
        return $this->users()->where('role', 'municipal_admin');
    }

    public function localities(): HasMany
    {
        return $this->hasMany(MunicipalityLocality::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(MunicipalDepartment::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PoliceReport::class)->where('report_type', 'community');
    }

    public function volunteerActivities(): HasMany
    {
        return $this->hasMany(VolunteerActivity::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(CommunityCampaign::class);
    }

    public function communityProjects(): HasMany
    {
        return $this->hasMany(CommunityProjectProposal::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(MunicipalityAnnouncement::class);
    }

    public function civicRewardTransactions(): HasMany
    {
        return $this->hasMany(CivicRewardTransaction::class);
    }

    public function civicRewards(): HasMany
    {
        return $this->hasMany(CivicReward::class);
    }

    public function nameFor(string $locale): string
    {
        $column = match ($locale) {
            'en', 'sq' => 'name_sq',
            'sr' => 'name_sr',
            'bs' => 'name_bs',
            'tr' => 'name_tr',
            'rom-x-kos' => 'name_rom',
            default => 'name_en',
        };

        return filled($this->{$column}) ? $this->{$column} : (string) $this->name_en;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
