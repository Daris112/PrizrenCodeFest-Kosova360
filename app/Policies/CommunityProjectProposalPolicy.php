<?php

namespace App\Policies;

use App\Models\CommunityProjectProposal;
use App\Models\User;

class CommunityProjectProposalPolicy
{
    public function view(User $user, CommunityProjectProposal $proposal): bool
    {
        return $proposal->proposer_user_id === $user->id
            || in_array($proposal->status, ['submitted', 'under_review', 'information_requested', 'approved', 'in_progress', 'completed'], true)
            || $this->reviewMunicipality($user, $proposal);
    }

    public function review(User $user, CommunityProjectProposal $proposal): bool
    {
        return $proposal->proposer_user_id !== $user->id && $this->reviewMunicipality($user, $proposal);
    }

    public function progress(User $user, CommunityProjectProposal $proposal): bool
    {
        return $this->reviewMunicipality($user, $proposal)
            || ($proposal->proposer_user_id === $user->id
                && in_array($proposal->status, ['approved', 'in_progress'], true));
    }

    private function reviewMunicipality(User $user, CommunityProjectProposal $proposal): bool
    {
        return $user->role === 'super_admin'
            || ($user->role === 'municipal_admin'
                && $user->municipality_id !== null
                && $proposal->municipality_id === $user->municipality_id);
    }
}
