<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoliceReportUpdate extends Model
{
    protected $fillable = [
        'previous_status',
        'new_status',
        'description',
        'staff_user_id',
        'is_internal',
        'action',
        'municipal_department_id',
    ];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function policeReport(): BelongsTo
    {
        return $this->belongsTo(PoliceReport::class);
    }

    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }

    public function municipalDepartment(): BelongsTo
    {
        return $this->belongsTo(MunicipalDepartment::class);
    }
}
