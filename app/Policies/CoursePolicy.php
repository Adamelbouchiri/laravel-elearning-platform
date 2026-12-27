<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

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
}
