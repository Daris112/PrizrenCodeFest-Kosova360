<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VolunteerRegistration extends Model
{
    protected $fillable = ['volunteer_activity_id', 'user_id', 'status', 'registered_at', 'cancelled_at'];

    protected function casts(): array
    {
        return ['registered_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(VolunteerActivity::class, 'volunteer_activity_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(ActivityAttendance::class);
    }
}
