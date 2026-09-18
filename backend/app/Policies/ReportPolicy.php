<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    public function viewAnyReport(User $user): bool
    {
        return $user->hasRole('user') && $user->isActive();
    }

    public function viewReport(User $user): bool
    {
        return $user->hasRole('user') && $user->isActive();
    }

    public function createReport(User $user): bool
    {
        return $user->hasRole('user') && $user->isActive();
    }
}
