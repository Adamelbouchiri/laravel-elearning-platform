<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteLessonRequest;
use App\Http\Requests\StoreLessonRequest;
use App\Http\Requests\UpdateLessonRequest;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function store(StoreLessonRequest $request): RedirectResponse
    {
        Lesson::create([...$request->validated(), 'content' => $this->storeFile($request)]);

        return back()->with('success', 'Lesson added.');
    }

    public function show(Lesson $lesson): View
    {
        Gate::authorize('manage', $lesson);

        return view('coach.lesson', compact('lesson'));
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $oldFile = $lesson->filePath();
        $lesson->fill($request->safe()->only(['name', 'description']));

        if ($request->hasFile('content')) {
            $lesson->content = $this->storeFile($request);
        }

        $lesson->save();

        if ($lesson->wasChanged('content')) {
            Storage::disk('local')->delete($oldFile);
        }

        return back()->with('success', 'Lesson saved.');
    }

    /** Swaps the lesson with the one above or below it. */
    public function move(Request $request, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manage', $lesson);
        $up = $request->validate(['direction' => 'required|in:up,down'])['direction'] === 'up';

        DB::transaction(function () use ($lesson, $up) {
            $ids = $lesson->course->lessons()->lockForUpdate()->pluck('id')->all();
            $from = array_search($lesson->id, $ids, true);
            $to = $up ? $from - 1 : $from + 1;

            if (! isset($ids[$to])) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $index => $id) {
                Lesson::whereKey($id)->update(['position' => $index + 1]);
            }
        });

        return back()->with('success', "Moved {$lesson->name} ".($up ? 'up.' : 'down.'));
    }

    /** Finishes a lesson and goes to the next one, or to the course after the last. */
    public function complete(CompleteLessonRequest $request): RedirectResponse
    {
        $lesson = Lesson::findOrFail($request->validated('lesson_id'));
        $request->user()->lessons()->syncWithoutDetaching([$lesson->id => ['isDone' => true]]);

        $course = $lesson->course;
        $isCompleted = ! $course->project && $request->user()->hasFinishedLessonsOf($course);

        // With a final project, the right answer completes the course instead.
        if ($isCompleted) {
            $request->user()->completeCourse($course);
        }

        $lessons = $course->lessons;
        $next = $lessons->get($lessons->search(fn (Lesson $other) => $other->is($lesson)) + 1);

        return ($next ? redirect()->route('myLesson.show', $next) : redirect()->route('myCourse.show', $course))
            ->with('finished', $lesson->id)
            ->with('completed', $isCompleted ? $course->id : null)
            ->with('success', $isCompleted ? "You finished {$lesson->name} and completed {$course->name}." : "You finished {$lesson->name}.");
    }

    /**
     * store() picks a random name and takes the extension from the content of
     * the file, not from the name the browser sent.
     */
    private function storeFile(Request $request): string
    {
        return basename($request->file('content')->store('lessons', 'local'));
    }
}
