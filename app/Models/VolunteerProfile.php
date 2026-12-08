<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VolunteerProfile extends Model
{
    protected $fillable = ['user_id', 'municipality_id', 'photo_path', 'biography', 'interests', 'is_public'];

    protected function casts(): array
    {
        return ['interests' => 'array', 'is_public' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(VolunteerRegistration::class, 'user_id', 'user_id');
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerAchievement::class, 'user_achievements')
            ->withPivot('awarded_at')
            ->withTimestamps();
    }
}
