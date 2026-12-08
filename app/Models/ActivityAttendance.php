<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityAttendance extends Model
{
    protected $fillable = [
        'volunteer_registration_id',
        'attended',
        'is_verified',
        'verified_minutes',
        'verified_by_user_id',
        'verified_at',
    ];

    protected function casts(): array
    {
        return ['attended' => 'boolean', 'is_verified' => 'boolean', 'verified_at' => 'datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(VolunteerRegistration::class, 'volunteer_registration_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(AttendanceAudit::class);
    }
}
