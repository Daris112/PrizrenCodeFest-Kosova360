<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityRoutingRule extends Model
{
    protected $fillable = [
        'municipality_id',
        'community_category_id',
        'municipal_department_id',
        'external_institution',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CommunityCategory::class, 'community_category_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(MunicipalDepartment::class, 'municipal_department_id');
    }
}
