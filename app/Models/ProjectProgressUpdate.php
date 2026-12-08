<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectProgressUpdate extends Model
{
    protected $fillable = [
        'community_project_proposal_id',
        'author_user_id',
        'title',
        'description',
        'photo_path',
        'is_public',
    ];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CommunityProjectProposal::class, 'community_project_proposal_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
