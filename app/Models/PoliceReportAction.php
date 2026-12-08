<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoliceReportAction extends Model
{
    protected $fillable = [
        'reference',
        'submission_key',
        'ticket_key',
        'police_report_id',
        'municipality_id',
        'created_by_user_id',
        'type',
        'status',
        'report_category',
        'report_subcategory',
        'incident_date',
        'incident_time',
        'incident_location',
        'municipality',
        'vehicle_registration',
        'recipient_name',
        'recipient_address',
        'fine_amount',
        'rationale',
        'internal_note',
    ];

    protected $hidden = [
        'submission_key',
        'ticket_key',
        'vehicle_registration',
        'recipient_name',
        'recipient_address',
        'fine_amount',
        'rationale',
        'internal_note',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(PoliceReport::class, 'police_report_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function municipalityRecord(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PoliceReportActionHistory::class, 'police_report_action_id');
    }

    public function evidence(): BelongsToMany
    {
        return $this->belongsToMany(
            PoliceReportAttachment::class,
            'police_report_action_attachments',
            'police_report_action_id',
            'police_report_attachment_id',
        );
    }
}
