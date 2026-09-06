<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function accessAdminOverview(User $actor): bool
    {
        return $actor->hasRole('admin') && $actor->isActive();
    }
}
