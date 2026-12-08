<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CivicReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'description', 'icon', 'points_required', 'municipality_id', 'quantity_available',
        'is_active', 'eligibility_conditions', 'redemption_instructions', 'image_path', 'created_by_user_id', 'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'points_required' => 'integer',
            'quantity_available' => 'integer',
            'is_active' => 'boolean',
            'eligibility_conditions' => 'array',
        ];
    }

    public function scopeAvailableTo(Builder $query, User $user): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $scope) => $scope->whereNull('municipality_id')
                ->orWhere('municipality_id', $user->municipality_id));
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CivicRewardRedemption::class);
    }
}
