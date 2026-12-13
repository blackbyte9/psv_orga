<?php

namespace App\Policies;

use App\Enums\MandateStatus;
use App\Models\MembershipMandate;
use App\Models\User;

class MembershipMandatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage members');
    }

    public function view(User $user, MembershipMandate $membershipMandate): bool
    {
        return $user->can('view', $membershipMandate->contract);
    }

    public function create(User $user): bool
    {
        return $user->can('manage members');
    }

    public function update(User $user, MembershipMandate $membershipMandate): bool
    {
        return $user->can('update', $membershipMandate->contract) && $membershipMandate->status === MandateStatus::Draft;
    }

    public function delete(User $user, MembershipMandate $membershipMandate): bool
    {
        return $this->update($user, $membershipMandate);
    }

    public function restore(User $user, MembershipMandate $membershipMandate): bool
    {
        return false;
    }

    public function forceDelete(User $user, MembershipMandate $membershipMandate): bool
    {
        return false;
    }
}
