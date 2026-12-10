<?php

namespace App\Policies;

use App\Models\MembershipContract;
use App\Models\User;

class MembershipContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage members');
    }

    public function view(User $user, MembershipContract $contract): bool
    {
        return $user->can('manage members');
    }

    public function create(User $user): bool
    {
        return $user->can('manage members');
    }

    public function update(User $user, MembershipContract $contract): bool
    {
        return $user->can('manage members');
    }

    public function delete(User $user, MembershipContract $contract): bool
    {
        return $user->can('manage members');
    }

    public function restore(User $user, MembershipContract $contract): bool
    {
        return $user->can('manage members');
    }

    public function forceDelete(User $user, MembershipContract $contract): bool
    {
        return $user->can('manage users');
    }
}
