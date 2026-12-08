<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerCertificate extends Model
{
    protected $fillable = [
        'user_id',
        'volunteer_activity_id',
        'volunteer_achievement_id',
        'reference',
        'title',
        'verified_minutes',
        'issued_at',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(VolunteerActivity::class, 'volunteer_activity_id');
    }

    public function achievement(): BelongsTo
    {
        return $this->belongsTo(VolunteerAchievement::class);
    }
}
