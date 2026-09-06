<?php

namespace App\Policies;

use App\Models\User;

class ProblemPolicy
{
    public function viewAnyProblem(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function viewProblem(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function createProblem(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function updateProblem(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }

    public function deleteProblem(User $user): bool
    {
        return $user->hasRole('admin') && $user->isActive();
    }
}
