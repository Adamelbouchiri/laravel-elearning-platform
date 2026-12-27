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

    /** Students need to be in the class, and to have paid when it is a paid class. */
    public function view(User $user, Classe $class): bool
    {
        return $user->hasRole('user') && $user->classes()
            ->whereKey($class->id)
            ->when($class->isPremium, fn ($query) => $query->where('user_classes.isPaid', true))
            ->exists();
    }
}
