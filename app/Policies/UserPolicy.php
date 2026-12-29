<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasRole('super_admin');
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasRole('super_admin') && $user->id !== $target->id;
    }
}
