<?php

namespace App\Policies;

use App\Models\PoliceReport;
use App\Models\User;

class PoliceReportPolicy
{
    private const STAFF_ROLES = ['police_staff', 'police_admin'];

    public function view(User $user, PoliceReport $report): bool
    {
        if ($report->report_type !== PoliceReport::REPORT_TYPE_POLICE) {
            return false;
        }

        if ($user->role === 'super_admin') {
            return false;
        }

        if ($user->role === 'police_admin') {
            return $user->municipality !== null && $report->belongsToMunicipality($user->municipality);
        }

        if ($user->role === 'citizen' && (int) $report->user_id === $user->id && ! $report->is_anonymous) {
            return true;
        }

        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return false;
        }

        return $report->assigned_to_user_id === $user->id;
    }

    public function updateStatus(User $user, PoliceReport $report): bool
    {
        if ($user->role === 'super_admin') {
            return false;
        }

        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return false;
        }

        if ($user->role === 'police_admin') {
            return $user->municipality !== null && $report->belongsToMunicipality($user->municipality);
        }

        return $report->assigned_to_user_id === $user->id;
    }

    public function updatePoliceStatus(User $user, PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_POLICE
            && $this->updateStatus($user, $report);
    }

    public function viewEnforcementActions(User $user, PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_POLICE
            && in_array($user->role, self::STAFF_ROLES, true)
            && $this->view($user, $report);
    }

    public function manageEnforcementActions(User $user, PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_POLICE
            && $report->status !== PoliceReport::STATUS_INVALID
            && $user->role === 'police_admin'
            && $user->municipality !== null
            && $report->belongsToMunicipality($user->municipality);
    }

    public function createEnforcementAction(User $user, PoliceReport $report): bool
    {
        return $this->manageEnforcementActions($user, $report);
    }

    public function invalidatePolice(User $user, PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_POLICE
            && $user->role === 'police_admin'
            && $user->municipality !== null
            && $report->belongsToMunicipality($user->municipality);
    }

    public function viewCommunity(User $user, PoliceReport $report): bool
    {
        if ($user->role === 'super_admin') {
            return false;
        }
        if ($report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY) {
            return false;
        }

        if ($report->user_id === $user->id && ! $report->is_anonymous) {
            return true;
        }

        return in_array($user->role, ['municipal_staff', 'municipal_admin'], true)
                && $user->municipality_id !== null
                && $report->municipality_id === $user->municipality_id;
    }

    public function manageCommunity(User $user, PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
            && (in_array($user->role, ['municipal_staff', 'municipal_admin'], true)
                    && $user->municipality_id !== null
                    && $report->municipality_id === $user->municipality_id);
    }

    public function invalidateCommunity(User $user, PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
            && $user->role === 'municipal_admin'
            && $user->municipality_id !== null
            && $report->municipality_id === $user->municipality_id;
    }
}
