<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LessonPolicy
{
    public function manage(User $user, Lesson $lesson): bool
    {
        return $user->can('manage', $lesson->course);
    }

    /** Students open lessons in order: the one before must be finished. */
    public function view(User $user, Lesson $lesson): Response|bool
    {
        if (! $user->can('view', $lesson->course)) {
            return false;
        }

        return in_array($lesson->id, $user->openLessonIds($lesson->course), true)
            ?: Response::deny('This lesson opens when you finish the one before it.');
    }
}
