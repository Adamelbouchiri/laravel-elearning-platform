@php
    $isFinished = in_array($lesson->id, $finishedIds, true);
    $isLast = $course->lessons->last()->is($lesson);
@endphp
<x-app-layout :title="$lesson->name" focus>
    <div class="flex items-start justify-between gap-4">
        <x-back :href="route('myCourse.show', $course)">{{ $course->name }}</x-back>
        <button type="button" data-focus-switch aria-pressed="true" class="focus-switch"><x-icon name="lamp" />Reading light</button>
    </div>
    <div class="grid gap-x-12 gap-y-8 grid-cols-[minmax(0,1fr)] @4xl:grid-cols-[minmax(0,2.4fr)_minmax(0,1fr)]">
        <article class="sheet @4xl:px-12">
            <h1>{{ $lesson->name }}</h1>
            <p class="mt-4 max-w-prose">{{ $lesson->description }}</p>
            <x-lesson-file :lesson="$lesson" class="mt-8" />

            <div class="mt-8 border-t border-crease pt-8">
                @if ($isFinished)
                    <p>You finished this lesson.
                        @if ($isLast)
                            <a href="{{ route('myCourse.show', $course) }}" class="link">Back to the course</a>
                        @else
                            <a href="{{ route('myLesson.show', $course->lessons[$course->lessons->search(fn ($other) => $other->is($lesson)) + 1]) }}" class="link">Go to the next lesson</a>
                        @endif
                    </p>
                @else
                    <form method="POST" action="{{ route('lesson.complete') }}">
                        @csrf
                        <input type="hidden" name="lesson_id" value="{{ $lesson->id }}">
                        <x-button class="w-full sm:w-auto" data-busy="Saving…">{{ $isLast ? 'Finish the last lesson' : 'Finish and go to the next lesson' }}</x-button>
                    </form>
                @endif
            </div>
        </article>
        <aside class="dims px-5 pb-10 sm:px-0 @4xl:pt-12">
            <h2>{{ $course->name }}</h2>
            <x-steps :course="$course" :finished-ids="$finishedIds" :current-id="$lesson->id" class="mt-4" />
        </aside>
    </div>
</x-app-layout>
