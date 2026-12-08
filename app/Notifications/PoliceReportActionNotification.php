<?php

namespace App\Notifications;

use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PoliceReportActionNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly PoliceReport $report,
        private readonly PoliceReportAction $action,
        private readonly bool $statusChanged,
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable instanceof User && $notifiable->receivesInAppNotification('police_reports')
            ? ['database']
            : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->statusChanged
                ? 'police_report_action_status_changed'
                : 'police_report_action_recorded',
            'reference' => $this->report->reference,
            'action_type' => $this->action->type,
            'status' => $this->action->status,
        ];
    }
}
