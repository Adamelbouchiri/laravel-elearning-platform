<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class MasterClassPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Coach) || $user->hasRole(UserRole::Admin);
    }
}
