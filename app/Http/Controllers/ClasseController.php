<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\AssignStudentRequest;
use App\Http\Requests\StoreClasseRequest;
use App\Models\Classe;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The classes of the signed-in coach. */
class ClasseController extends Controller
{
    public function index(Request $request): View
    {
        $classes = $request->user()->taughtClasses()->withCount(['users', 'courses'])->latest('start')->paginate(12);

        return view('coach.classes', compact('classes'));
    }

    public function create(): View
    {
        return view('coach.create-class');
    }

    public function store(StoreClasseRequest $request): RedirectResponse
    {
        $class = $request->user()->taughtClasses()->create($request->classe());

        return redirect()->route('classe.show', $class)->with('success', 'Class created. Add the first course next.');
    }

    public function show(Request $request, Classe $class): View
    {
        Gate::authorize('manage', $class);

        $class->load('courses.lessons');
        $lessonIds = $class->courses->flatMap->lessons->pluck('id')->all();

        $students = $class->users()
            ->withCount(['lessons as finished_count' => fn ($query) => $query
                ->where('user_lessons.isDone', true)
                ->whereIn('lessons.id', $lessonIds)])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('coach.class', [
            'class' => $class,
            'lessonCount' => count($lessonIds),
            'students' => $students,
            'search' => $search = $request->string('student')->trim()->toString(),
            'found' => $search === '' ? collect() : $this->studentsToAdd($class, $search),
        ]);
    }

    /** Approved students who are not in the class yet. */
    private function studentsToAdd(Classe $class, string $search): Collection
    {
        return User::where('role', UserRole::Student)
            ->where('isApproved', true)
            ->whereDoesntHave('classes', fn ($query) => $query->whereKey($class->id))
            ->whereAny(['name', 'email'], 'like', "%{$search}%")
            ->orderBy('name')
            ->take(10)
            ->get();
    }

    public function assign(AssignStudentRequest $request, EnrollmentService $enrollment): RedirectResponse
    {
        $enrollment->joinFree(
            User::findOrFail($request->validated('user_id')),
            Classe::findOrFail($request->validated('class_id')),
        );

        return back()->with('success', 'Student added to the class.');
    }
}
