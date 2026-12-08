<?php

namespace App\Policies;

use App\Models\CommunityDuplicateMatch;
use App\Models\PoliceReport;
use App\Models\User;

class CommunityDuplicateMatchPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['municipal_admin', 'municipal_staff'], true)
            && $user->municipality_id !== null;
    }

    public function view(User $user, CommunityDuplicateMatch $match): bool
    {
        return $this->canReview($user, $match);
    }

    public function review(User $user, CommunityDuplicateMatch $match): bool
    {
        return $this->canReview($user, $match);
    }

    private function canReview(User $user, CommunityDuplicateMatch $match): bool
    {
        if (! in_array($user->role, ['municipal_admin', 'municipal_staff'], true)
            || $user->municipality_id === null || $match->municipality_id !== $user->municipality_id) {
            return false;
        }

        return PoliceReport::query()->whereIn('id', [$match->report_id, $match->candidate_report_id])
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('municipality_id', $user->municipality_id)->count() === 2;
    }
}
