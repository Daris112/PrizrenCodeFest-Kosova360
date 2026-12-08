<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectStatusHistory extends Model
{
    protected $table = 'project_status_history';

    protected $fillable = [
        'community_project_proposal_id',
        'actor_user_id',
        'previous_status',
        'new_status',
        'public_message',
        'internal_note',
    ];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CommunityProjectProposal::class, 'community_project_proposal_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
