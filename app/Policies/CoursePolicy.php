<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CoursePolicy
{
    public function manage(User $user, Course $course): bool
    {
        return $user->can('manage', $course->classe);
    }

    public function view(User $user, Course $course): bool
    {
        return $user->can('view', $course->classe);
    }

    /** Only for the student who completed the course. */
    public function certificate(User $user, Course $course): Response|bool
    {
        return $user->hasCompleted($course) ?: Response::deny('You get the certificate when you complete this course.');
    }

    /** The final project opens after the last lesson. */
    public function answerProject(User $user, Course $course): bool
    {
        return $user->can('view', $course) && $user->hasFinishedLessonsOf($course);
    }
}
