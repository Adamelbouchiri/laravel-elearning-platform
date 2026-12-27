<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Models\userClasses;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class userController extends Controller
{
    public function index()
    {
        return view('user.classesCalendar');
    }

    public function showClasses()
    {
        $classes = Auth::user()->classes;
        return view('user.showClasses', compact('classes'));
    }

    public function showCourses()
    {
        return view('user.userCourse');
    }

    public function create()
    {
        $classes = Classe::all();

        $classes = $classes->map(function ($e) {
            return [
                "start" => $e->start,
                "end" => $e->end,
                "color" => "#94c4c6",
                "premium" => $e->isPremium,
                "id" => $e->id,
                "title" => $e->name,
                "seats" => $e->seats,
            ];
        });

        return response()->json([
            "classes" => $classes
        ]);
    }

    public function joinClass(Request $request, EnrollmentService $enrollment)
    {
        $request->validate(['class_id' => 'required|exists:classes,id']);

        $class = Classe::findOrFail($request->class_id);
        $enrollment->joinFree($request->user(), $class);

        return redirect()->route('myClass.show', $class)->with('success', 'You joined this class.');
    }

    public function show(Classe $class)
    {
        Gate::authorize('view', $class);

        return view('user.userSingleClass', compact('class'));
    }

    public function courseShow(Course $course)
    {
        Gate::authorize('view', $course);

        $finishedIds = Auth::user()->finishedLessonIds($course);

        // A lesson is open when it is the first one or the one before is finished.
        $openIds = [];
        $previousFinished = true;
        foreach ($course->lessons as $lesson) {
            if ($previousFinished) {
                $openIds[] = $lesson->id;
            }
            $previousFinished = in_array($lesson->id, $finishedIds, true);
        }

        $showProject = $course->project !== null && Auth::user()->hasFinishedLessonsOf($course);

        return view('user.userCourse', compact('course', 'openIds', 'showProject'));
    }

    public function lessonShow(Lesson $lesson)
    {
        Gate::authorize('view', $lesson);

        $extension = substr($lesson->content, -3);
        return view('user.userLesson', compact('lesson', 'extension'));
    }

    public function payClass(Classe $class)
    {

        $user = User::where('id', Auth::user()->id)->first();
        $userClass = userClasses::where('user_id', $user->id)->where('classe_id', $class->id)->first();

        if ($userClass && $userClass->isPaid == true) {
            return back()->with('error', 'You have already paid for this class');
        }

        Stripe::setApiKey(config('stripe.sk'));

        $session = Session::create([
            'line_items'  => [
                [
                    'price_data' => [
                        'currency'     => 'usd',
                        'product_data' => [
                            "name" => $class->name,
                            "description" => "pay the previewed amount to join the class"
                        ],
                        'unit_amount'  => 4500,
                    ],
                    'quantity'   => 1,
                ],

            ],
            'mode'        => 'payment',
            'success_url' => route('success', $class->id),
            'cancel_url'  => route('dashboard'),
        ]);

        return redirect()->away($session->url);
    }

    public function success(Classe $class)
    {
        return view('user.paymentSuccess', compact('class'));
    }

    public function failed()
    {
        return view('user.paymentFailed');
    }

    public function userProfile()
    {
        $user = User::where('id', Auth::user()->id)->first();
        $courses = $user->courses;
        return view('user.profile', compact('courses'));
    }
}
