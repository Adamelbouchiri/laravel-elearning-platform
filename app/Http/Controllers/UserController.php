<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinClasseRequest;
use App\Models\Classe;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The pages of the signed-in student. */
class UserController extends Controller
{
    public function calendar(): View
    {
        return view('user.classesCalendar');
    }

    /** The classes in the format the calendar expects. */
    public function calendarEvents(): JsonResponse
    {
        return response()->json([
            'classes' => Classe::orderBy('start')->get()->map(fn (Classe $class) => [
                // Without a time zone, so everyone sees the hour the coach typed in.
                'start' => $class->start->format('Y-m-d\TH:i:s'),
                'end' => $class->end->format('Y-m-d\TH:i:s'),
                'color' => '#94c4c6',
                'premium' => $class->isPremium,
                'id' => $class->id,
                'title' => $class->name,
                'seats' => $class->seats,
            ]),
        ]);
    }

    public function joinClass(JoinClasseRequest $request, EnrollmentService $enrollment): RedirectResponse
    {
        $class = Classe::findOrFail($request->validated('class_id'));
        $enrollment->joinFree($request->user(), $class);

        return redirect()->route('myClass.show', $class)->with('success', 'You joined this class.');
    }

    public function classes(Request $request): View
    {
        $classes = $request->user()->classes()->with('coach')->latest('start')->paginate(12);

        return view('user.showClasses', compact('classes'));
    }

    public function showClass(Classe $class): View
    {
        Gate::authorize('view', $class);

        return view('user.userSingleClass', compact('class'));
    }

    public function showCourse(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);

        return view('user.userCourse', [
            'course' => $course,
            'openIds' => $request->user()->openLessonIds($course),
            'showProject' => $course->project !== null && $request->user()->hasFinishedLessonsOf($course),
        ]);
    }

    public function showLesson(Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);

        return view('user.userLesson', ['lesson' => $lesson, 'extension' => $lesson->extension()]);
    }

    public function profile(Request $request): View
    {
        $courses = $request->user()->courses()->wherePivot('completed', true)->get();

        return view('user.profile', compact('courses'));
    }
}
