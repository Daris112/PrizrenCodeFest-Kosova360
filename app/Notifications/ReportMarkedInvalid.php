<?php

namespace App\Notifications;

use App\Models\PoliceReport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReportMarkedInvalid extends Notification
{
    use Queueable;

    public function __construct(private readonly PoliceReport $report, private readonly string $reason) {}

    public function via(object $notifiable): array
    {
        $category = $this->report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
            ? 'community_reports'
            : 'police_reports';

        return $notifiable instanceof User && $notifiable->receivesInAppNotification($category)
            ? ['database']
            : [];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->report->report_type.'_report_invalidated',
            'reference' => $this->report->reference,
            'reason' => $this->reason,
        ];
    }
}
