<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MunicipalDepartment extends Model
{
    protected $fillable = ['municipality_id', 'name', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PoliceReport::class);
    }

    public function routingRules(): HasMany
    {
        return $this->hasMany(CommunityRoutingRule::class);
    }
}
