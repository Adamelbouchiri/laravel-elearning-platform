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
        return $user->can('view', $lesson->course)
            && in_array($lesson->id, $user->openLessonIds($lesson->course), true);
    }
}
