<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

class LessonPolicy
{
    public function manage(User $user, Lesson $lesson): bool
    {
        return $user->can('manage', $lesson->course);
    }

    /** Students open lessons in order: the one before must be finished. */
    public function view(User $user, Lesson $lesson): bool
    {
        if (! $user->can('view', $lesson->course)) {
            return false;
        }

        $previous = $lesson->previous();

        return $previous === null
            || in_array($previous->id, $user->finishedLessonIds($lesson->course), true);
    }
}
