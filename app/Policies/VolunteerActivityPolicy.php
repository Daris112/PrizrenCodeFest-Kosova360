<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VolunteerActivity;

class VolunteerActivityPolicy
{
    public function register(User $user, VolunteerActivity $activity): bool
    {
        return $activity->status === 'published'
            && $activity->approved_at !== null
            && $activity->starts_at->isFuture()
            && ($activity->registration_deadline === null || $activity->registration_deadline->isFuture());
    }

    public function manage(User $user, VolunteerActivity $activity): bool
    {
        if ($user->role === 'volunteer_organizer' && $activity->organizer_user_id === $user->id) {
            return true;
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        return in_array($user->role, ['municipal_staff', 'municipal_admin'], true)
            && $user->municipality_id !== null
            && $activity->municipality_id === $user->municipality_id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['volunteer_organizer', 'municipal_staff', 'municipal_admin', 'super_admin'], true)
            && (! in_array($user->role, ['municipal_staff', 'municipal_admin'], true) || $user->municipality_id !== null);
    }

    public function approve(User $user, VolunteerActivity $activity): bool
    {
        return $activity->organizer_user_id !== $user->id
            && ($user->role === 'super_admin'
                || ($user->role === 'municipal_admin'
                    && $user->municipality_id !== null
                    && $activity->municipality_id === $user->municipality_id));
    }
}
