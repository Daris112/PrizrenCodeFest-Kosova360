<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityDuplicateAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['municipality_id', 'actor_id', 'group_id', 'match_id', 'event_type', 'previous_state', 'new_state', 'reason'];

    protected function casts(): array
    {
        return ['previous_state' => 'array', 'new_state' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
