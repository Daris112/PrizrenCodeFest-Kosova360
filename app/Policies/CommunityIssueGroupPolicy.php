<?php

namespace App\Policies;

use App\Models\CommunityIssueGroup;
use App\Models\User;

class CommunityIssueGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['municipal_admin', 'municipal_staff'], true)
            && $user->municipality_id !== null;
    }

    public function view(User $user, CommunityIssueGroup $group): bool
    {
        return in_array($user->role, ['municipal_admin', 'municipal_staff'], true)
            && $user->municipality_id !== null && $group->municipality_id === $user->municipality_id;
    }

    public function update(User $user, CommunityIssueGroup $group): bool
    {
        return $this->view($user, $group);
    }
}
