<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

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
            'startTime' => 'required|date|after_or_equal:today',
            'endTime' => 'required|date|after:startTime',
        ]);

        Auth::user()->taughtClasses()->create([
            'name' => $request->name,
            'seats' => $request->seats,
            'isPremium' => $request->premium,
            'start' => Carbon::parse($request->startTime),
            'end' => Carbon::parse($request->endTime),
        ]);

        return back()->with('success', 'Classe created successfully');
    }

    public function assignUsers(Request $request)
    {
        request()->validate([
            'user_id' => 'required',
            'class_id' => 'required',
        ]);

        $class = Classe::findOrFail($request->class_id);
        Gate::authorize('manage', $class);

        $user = User::where('id', $request->user_id)->first();

        if ($class->seats === 0) {
            return back()->with('error', 'No seats available for this class');
        }
        
        if ($class->users()->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'User already assigned to this class');
        } 
        
        $class->seats -= 1;
        $class->save();
        $class->users()->attach($user->id);

        $coursesIds = $class->courses()->pluck('id')->toArray();
        $user->courses()->attach($coursesIds);
        
        foreach($class->courses as $course) {
            $lessonIds = $course->lessons->pluck('id')->toArray();
            $user->lessons()->attach($lessonIds);
        }

        return back()->with('success', 'User assigned successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Classe $class)
    {
        Gate::authorize('manage', $class);

        $users = User::where('role', 'user')->where('isApproved', true)->get();
        return view('coach.showSingleClass', compact('class', "users"));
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
