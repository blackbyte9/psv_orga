<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage members');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->can('manage members');
    }

    public function create(User $user): bool
    {
        return $user->can('manage members');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('manage members');
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('manage members');
    }

    public function restore(User $user, Contact $contact): bool
    {
        return $user->can('manage members');
    }

    public function forceDelete(User $user, Contact $contact): bool
    {
        return $user->can('manage users');
    }
}
