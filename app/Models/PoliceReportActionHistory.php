<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoliceReportActionHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'previous_status',
        'new_status',
        'changed_by_user_id',
        'explanation',
        'changed_at',
    ];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(PoliceReportAction::class, 'police_report_action_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
