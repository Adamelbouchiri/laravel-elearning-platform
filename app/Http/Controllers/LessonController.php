<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteLessonRequest;
use App\Http\Requests\StoreLessonRequest;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function store(StoreLessonRequest $request): RedirectResponse
    {
        // store() picks a random name and takes the extension from the content
        // of the file, not from the name the browser sent.
        $path = $request->file('content')->store('lessons', 'local');

        Lesson::create([...$request->validated(), 'content' => basename($path)]);

        return back()->with('success', 'Lesson created successfully');
    }

    public function show(Lesson $lesson): View
    {
        Gate::authorize('manage', $lesson);

        return view('coach.lesson', ['lesson' => $lesson, 'extension' => $lesson->extension()]);
    }

    public function complete(CompleteLessonRequest $request): RedirectResponse
    {
        $request->user()->lessons()->syncWithoutDetaching([
            $request->validated('lesson_id') => ['isDone' => true],
        ]);

        return back()->with('success', 'Lesson completed successfully');
    }
}
