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
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The classes of the signed-in coach. */
class ClasseController extends Controller
{
    public function index(Request $request): View
    {
        $classes = $request->user()->taughtClasses()->with('coach')->latest('start')->paginate(12);

        return view('coach.showClasses', compact('classes'));
    }

    public function create(): View
    {
        return view('coach.createClass');
    }

    public function store(StoreClasseRequest $request): RedirectResponse
    {
        $request->user()->taughtClasses()->create($request->classe());

        return back()->with('success', 'Class created successfully');
    }

    public function show(Classe $class): View
    {
        Gate::authorize('manage', $class);

        $users = User::where('role', UserRole::Student)->where('isApproved', true)->orderBy('name')->paginate(20);

        return view('coach.showSingleClass', compact('class', 'users'));
    }

    public function assign(AssignStudentRequest $request, EnrollmentService $enrollment): RedirectResponse
    {
        $enrollment->joinFree(
            User::findOrFail($request->validated('user_id')),
            Classe::findOrFail($request->validated('class_id')),
        );

        return back()->with('success', 'User assigned successfully');
    }
}
