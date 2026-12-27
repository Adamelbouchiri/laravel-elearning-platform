<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LessonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    public function nextLesson(Request $request)
    {
        request()->validate([
            'lesson_id' => 'required|integer',
        ]);

        $lesson = Lesson::findOrFail($request->lesson_id);
        Gate::authorize('view', $lesson);

        Auth::user()->lessons()->syncWithoutDetaching([$lesson->id => ['isDone' => true]]);

        return back()->with('success', 'Lesson Completed Successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        request()->validate([
            'name' => 'required',
            'description' => 'required',
            'course_id' => 'required',
            'content' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,mp4,avi,mov', 'max:'.config('lessons.max_upload_kb')],
        ]);

        Gate::authorize('manage', Course::findOrFail($request->course_id));

        // store() picks a random name and takes the extension from the content
        // of the file, not from the name the browser sent.
        $path = $request->file('content')->store('lessons', 'local');

        Lesson::create([
            'name' => $request->name,
            'description' => $request->description,
            'course_id' => $request->course_id,
            'content' => basename($path),
        ]);

        return back()->with('success', 'Lesson created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Lesson $lesson)
    {
        Gate::authorize('manage', $lesson);

        $extension = substr($lesson->content, -3);

        return view('coach.lesson', compact('lesson', 'extension'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Lesson $lesson)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Lesson $lesson)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lesson $lesson)
    {
        //
    }
}
