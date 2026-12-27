<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\User;
use App\Services\EnrollmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ClasseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('coach.createClass');
    }

    public function showClasses()
    {
        $classes = Auth::user()->taughtClasses;

        return view('coach.showClasses', compact('classes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        request()->validate([
            'name' => 'required',
            'seats' => 'required|integer|min:1|max:10',
            'premium' => 'required|boolean',
            'price' => 'exclude_unless:premium,1|required|decimal:0,2|min:0.5|max:9999.99',
            'startTime' => 'required|date|after_or_equal:today',
            'endTime' => 'required|date|after:startTime',
        ]);

        Auth::user()->taughtClasses()->create([
            'name' => $request->name,
            'seats' => $request->seats,
            'isPremium' => $request->boolean('premium'),
            // The form uses 45.00, the database and Stripe use 4500.
            'price' => $request->boolean('premium') ? (int) round($request->float('price') * 100) : null,
            'currency' => config('stripe.currency'),
            'start' => Carbon::parse($request->startTime),
            'end' => Carbon::parse($request->endTime),
        ]);

        return back()->with('success', 'Classe created successfully');
    }

    public function assignUsers(Request $request, EnrollmentService $enrollment)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'user')->where('isApproved', true)],
        ]);

        $class = Classe::findOrFail($request->class_id);
        Gate::authorize('manage', $class);

        $enrollment->joinFree(User::findOrFail($request->user_id), $class);

        return back()->with('success', 'User assigned successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Classe $class)
    {
        Gate::authorize('manage', $class);

        $users = User::where('role', 'user')->where('isApproved', true)->get();

        return view('coach.showSingleClass', compact('class', 'users'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Classe $classe)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Classe $classe)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Classe $classe)
    {
        //
    }
}
