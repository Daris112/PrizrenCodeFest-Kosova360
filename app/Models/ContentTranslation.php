<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentTranslation extends Model
{
    protected $fillable = ['content_type', 'content_id', 'field', 'source_locale', 'target_locale', 'source_hash', 'generated_translation', 'translated_text', 'status', 'provider', 'reviewer_id', 'approved_at', 'error_code'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
