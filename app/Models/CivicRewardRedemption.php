<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CivicRewardRedemption extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'reference', 'request_key', 'user_id', 'municipality_id', 'civic_reward_id', 'points_cost', 'status',
        'requested_at', 'reviewed_by_user_id', 'reviewed_at', 'review_reason',
        'fulfilled_at', 'fulfilled_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'points_cost' => 'integer',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'fulfilled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(CivicReward::class, 'civic_reward_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function fulfiller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fulfilled_by_user_id');
    }
}
