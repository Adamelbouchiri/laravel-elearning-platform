<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerProjectRequest;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\StoreFinalProjectRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Http\Requests\UpdateFinalProjectRequest;
use App\Models\Course;
use App\Models\FinalProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $course = Course::create($request->validated());

        return redirect()->route('course.show', $course)->with('success', 'Course added. Add the first lesson next.');
    }

    public function show(Course $course): View
    {
        Gate::authorize('manage', $course);

        return view('coach.course', compact('course'));
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return back()->with('success', 'Course saved.');
    }

    public function storeProject(StoreFinalProjectRequest $request): RedirectResponse
    {
        FinalProject::create($request->validated());

        return back()->with('success', 'Final project added.');
    }

    public function updateProject(UpdateFinalProjectRequest $request, Course $course): RedirectResponse
    {
        ($course->project ?? abort(404))->update($request->validated());

        return back()->with('success', 'Final project saved.');
    }

    /** What the students answered, the newest first. */
    public function answers(Course $course): View
    {
        Gate::authorize('manage', $course);

        $submissions = $course->project?->submissions()->with('user')->latest()->latest('id')->paginate(20);

        return view('coach.answers', compact('course', 'submissions'));
    }

    public function answerProject(AnswerProjectRequest $request): RedirectResponse
    {
        // The project always comes from the course, never from the form.
        $course = Course::findOrFail($request->validated('course_id'));
        $project = $course->project ?? abort(404);
        $student = $request->user();
        $isCorrect = $project->answer === $request->validated('answer');

        $project->submissions()->create([
            'user_id' => $student->id,
            'answer' => $request->validated('answer'),
            'is_correct' => $isCorrect,
        ]);

        if (! $isCorrect) {
            return back()->withInput()->with('error', 'That is not the answer yet. Look at the lessons again and try once more.');
        }

        // Keep the first date when someone answers again.
        if (! $student->courses()->whereKey($course->id)->wherePivot('completed', true)->exists()) {
            $student->courses()->syncWithoutDetaching([$course->id => ['completed' => true, 'completed_at' => now()]]);
        }

        return back()->with('success', "Correct. You completed {$course->name}.");
    }
}
