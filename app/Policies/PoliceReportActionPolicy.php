<?php

namespace App\Policies;

use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Models\User;
use App\Support\PoliceReportActionCatalog;

class PoliceReportActionPolicy
{
    public function __construct(private readonly PoliceReportActionCatalog $catalog) {}

    public function viewAny(User $user): bool
    {
        return $user->role === 'police_admin' && $user->municipality_id !== null;
    }

    public function view(User $user, PoliceReportAction $action): bool
    {
        $report = $action->report;

        return $this->catalog->isTicketType($action->type)
            && $report instanceof PoliceReport
            && $user->can('manageEnforcementActions', $report);
    }
}
