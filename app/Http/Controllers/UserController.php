<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalendarRangeRequest;
use App\Http\Requests\JoinClasseRequest;
use App\Models\Classe;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\EnrollmentService;
use App\Services\ProgressService;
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
        return view('student.calendar');
    }

    /** The classes in the format the calendar expects. Ended ones only for students who are in them. */
    public function calendarEvents(CalendarRangeRequest $request): JsonResponse
    {
        $joinedIds = $request->user()->openClasses()->pluck('classes.id')->all();

        $classes = Classe::with('coach')
            ->tap($request->visible(...))
            ->where(fn ($query) => $query->where('end', '>', now())->orWhereIn('id', $joinedIds))
            ->orderBy('start')
            ->get();

        return response()->json([
            'classes' => $classes->map(fn (Classe $class) => [
                // Without a time zone, so everyone sees the hour the coach typed in.
                'start' => $class->start->format('Y-m-d\TH:i:s'),
                'end' => $class->end->format('Y-m-d\TH:i:s'),
                'premium' => $class->isPremium,
                'id' => $class->id,
                'title' => $class->name,
                'seats' => $class->seats,
                'coach' => $class->coach->name,
                'price' => $class->priceLabel(),
                'joined' => in_array($class->id, $joinedIds, true),
            ]),
        ]);
    }

    public function joinClass(JoinClasseRequest $request, EnrollmentService $enrollment): RedirectResponse
    {
        $class = Classe::findOrFail($request->validated('class_id'));
        $enrollment->joinFree($request->user(), $class);

        return redirect()->route('myClass.show', $class)->with('success', 'You joined this class.');
    }

    public function classes(Request $request, ProgressService $progress): View
    {
        return view('student.classes', [
            'classes' => $request->user()->openClasses()->with(ProgressService::RELATIONS)->latest('start')->paginate(12),
            'finishedIds' => $progress->finishedIds($request->user()),
        ]);
    }

    public function showClass(Request $request, Classe $class, ProgressService $progress): View
    {
        Gate::authorize('view', $class);

        return view('student.class', [
            'class' => $class->load(ProgressService::RELATIONS),
            'finishedIds' => $progress->finishedIds($request->user()),
        ]);
    }

    public function showCourse(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);

        return view('student.course', [
            'course' => $course,
            'finishedIds' => $request->user()->finishedLessonIds($course),
            'projectIsOpen' => $request->user()->can('answerProject', $course),
            'isCompleted' => $request->user()->hasCompleted($course),
        ]);
    }

    public function showLesson(Request $request, Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);

        return view('student.lesson', [
            'lesson' => $lesson,
            'course' => $lesson->course,
            'finishedIds' => $request->user()->finishedLessonIds($lesson->course),
        ]);
    }

    /** A page to print. The date and the names always come from the database. */
    public function certificate(Request $request, Course $course): View
    {
        Gate::authorize('certificate', $course);

        return view('student.certificate', [
            'course' => $course->load('classe.coach'),
            'completedAt' => $request->user()->courses()->findOrFail($course->id)->pivot->completed_at,
        ]);
    }

    public function profile(Request $request): View
    {
        $courses = $request->user()->courses()
            ->with('classe')
            ->wherePivot('completed', true)
            ->orderByPivot('completed_at', 'desc')
            ->get();

        return view('student.profile', compact('courses'));
    }
}
