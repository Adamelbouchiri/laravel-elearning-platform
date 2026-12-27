<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Collection;

/** Answers "how far am I" and "what do I do next" for a student. */
class ProgressService
{
    /** Everything the progress of these classes needs, in a fixed number of queries. */
    public const RELATIONS = ['coach', 'courses.lessons', 'courses.project'];

    /** @return array<int, int> the ids of all lessons the student finished */
    public function finishedIds(User $student): array
    {
        return $student->lessons()->wherePivot('isDone', true)->pluck('lessons.id')->all();
    }

    /**
     * The next step: a lesson, or the final project when "lesson" is null.
     * The course the student worked on last comes first.
     *
     * @param  Collection<int, Classe>  $classes  loaded with RELATIONS
     * @return array{class: Classe, course: Course, lesson: Lesson|null}|null
     */
    public function next(User $student, Collection $classes, array $finishedIds): ?array
    {
        $lastCourseId = $student->lessons()
            ->wherePivot('isDone', true)
            ->orderByPivot('updated_at', 'desc')
            ->orderByPivot('id', 'desc')
            ->value('course_id');
        $completedIds = $student->courses()->wherePivot('completed', true)->pluck('courses.id')->all();

        return $classes
            ->flatMap(fn (Classe $class) => $class->courses->map(fn ($course) => ['class' => $class, 'course' => $course]))
            ->sortBy(fn (array $step) => $step['course']->id === $lastCourseId ? 0 : 1)
            ->map(fn (array $step) => [...$step, 'lesson' => $step['course']->lessons->whereNotIn('id', $finishedIds)->first()])
            ->first(fn (array $step) => $step['lesson'] !== null || (
                $step['course']->lessons->isNotEmpty()
                && $step['course']->project !== null
                && ! in_array($step['course']->id, $completedIds, true)
            ));
    }
}
