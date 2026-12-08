<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityCategory extends Model
{
    protected $fillable = [
        'slug',
        'name_sq',
        'name_sr',
        'name_en',
        'name_bs',
        'name_tr',
        'name_rom',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PoliceReport::class, 'community_category_id');
    }

    public function nameFor(string $locale): string
    {
        $column = match ($locale) {
            'sq' => 'name_sq',
            'sr' => 'name_sr',
            'bs' => 'name_bs',
            'tr' => 'name_tr',
            'rom-x-kos' => 'name_rom',
            default => 'name_en',
        };

        return filled($this->{$column}) ? $this->{$column} : (string) $this->name_en;
    }
}
