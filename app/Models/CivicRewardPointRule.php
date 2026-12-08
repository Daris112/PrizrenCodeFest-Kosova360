<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CivicRewardPointRule extends Model
{
    use HasFactory;

    protected $fillable = ['contribution_type', 'points', 'is_active', 'updated_by_user_id'];

    protected function casts(): array
    {
        return ['points' => 'integer', 'is_active' => 'boolean'];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
