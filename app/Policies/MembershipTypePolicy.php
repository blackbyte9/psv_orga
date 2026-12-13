<?php

namespace App\Policies;

use App\Models\MembershipType;
use App\Models\User;

class MembershipTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage prices');
    }

    public function view(User $user, MembershipType $membershipType): bool
    {
        return $user->can('manage prices');
    }

    public function create(User $user): bool
    {
        return $user->can('manage prices');
    }

    public function update(User $user, MembershipType $membershipType): bool
    {
        return $user->can('manage prices');
    }

    public function delete(User $user, MembershipType $membershipType): bool
    {
        return false;
    }
}
