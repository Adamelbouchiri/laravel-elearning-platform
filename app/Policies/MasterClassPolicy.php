<?php

namespace App\Policies;

use App\Models\User;

class MasterClassPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('coach') || $user->hasRole('admin');
    }
}
