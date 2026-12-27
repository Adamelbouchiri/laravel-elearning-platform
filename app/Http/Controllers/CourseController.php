<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerProjectRequest;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\StoreFinalProjectRequest;
use App\Models\Course;
use App\Models\FinalProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        Course::create($request->validated());

        return back()->with('success', 'Course added to this class successfully');
    }

    public function show(Course $course): View
    {
        Gate::authorize('manage', $course);

        return view('coach.course', compact('course'));
    }

    public function storeProject(StoreFinalProjectRequest $request): RedirectResponse
    {
        FinalProject::create($request->validated());

        return back()->with('success', 'Project added to this course successfully');
    }

    public function answerProject(AnswerProjectRequest $request): RedirectResponse
    {
        // The project always comes from the course, never from the form.
        $course = Course::findOrFail($request->validated('course_id'));
        $project = $course->project ?? abort(404);

        if ($project->answer !== $request->validated('answer')) {
            return back()->with('error', 'Incorrect answer, try again');
        }

        $request->user()->courses()->syncWithoutDetaching([$course->id => ['completed' => true]]);

        return back()->with('success', 'Correct answer, you completed the course');
    }
}
