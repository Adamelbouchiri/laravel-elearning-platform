<?php

namespace App\Policies;

use App\Models\Classe;
use App\Models\User;

class ClassePolicy
{
    /** The coach who teaches the class may see and edit everything in it. */
    public function manage(User $user, Classe $class): bool
    {
        return $user->hasRole('coach') && $class->coach_id === $user->id;
    }
}
