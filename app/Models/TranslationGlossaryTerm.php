<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TranslationGlossaryTerm extends Model
{
    protected $fillable = ['source_locale', 'target_locale', 'source_term', 'translated_term', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
