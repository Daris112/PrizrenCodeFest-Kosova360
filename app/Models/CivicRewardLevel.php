<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CivicRewardLevel extends Model
{
    use HasFactory;

    protected $fillable = ['level_key', 'name', 'minimum_points', 'sort_order', 'updated_by_user_id'];

    protected function casts(): array
    {
        return ['minimum_points' => 'integer', 'sort_order' => 'integer'];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
