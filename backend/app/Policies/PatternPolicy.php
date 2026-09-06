<?php

namespace App\Policies;

use App\Models\User;

class PatternPolicy
{
    public function viewAnyPattern(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function viewPattern(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function createPattern(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function updatePattern(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function deletePattern(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }
}
