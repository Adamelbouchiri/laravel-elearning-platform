{{-- The lessons of a course in order: finished, open or locked, then the project. --}}
@props(['course', 'finishedIds', 'currentId' => null, 'isCompleted' => false, 'descriptions' => false])
@php
    $openIds = auth()->user()->openLessonIds($course, $finishedIds);
    $here = $currentId ?? $course->lessons->whereIn('id', $openIds)->whereNotIn('id', $finishedIds)->first()?->id;
    $allFinished = $course->lessons->isNotEmpty() && $course->lessons->whereNotIn('id', $finishedIds)->isEmpty();
    $dot = 'dot mt-1 flex size-5 items-center justify-center rounded-full border-2';
    $filled = 'border-(--heading) bg-(--heading) text-(--surface)';
    $brass = 'border-ink bg-brass text-ink';
    $hollow = 'border-(--muted)';
@endphp
<ol {{ $attributes }}>
    @foreach ($course->lessons as $lesson)
        @php
            $finished = in_array($lesson->id, $finishedIds, true);
            $open = in_array($lesson->id, $openIds, true);
            $isHere = $lesson->id === $here;
            $previous = $loop->first ? null : $course->lessons[$loop->index - 1]->name;
        @endphp
        <li class="step grid grid-cols-[1.25rem_1fr] gap-4 py-3" @if ($isHere) aria-current="step" @endif
            @if ($finished) data-finished @endif @if (session('finished') === $lesson->id) data-just @endif>
            <span aria-hidden="true" @class([$dot, $brass => $isHere, $filled => $finished && ! $isHere, $hollow => ! $finished && ! $isHere])>
                @if ($finished)
                    <svg viewBox="0 0 12 12" class="size-3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6.5 5 9l5-6"/></svg>
                @endif
            </span>
            <span class="min-w-0">
                @if ($open && $lesson->id !== $currentId)
                    <a href="{{ route('myLesson.show', $lesson) }}" @class(['link', 'font-semibold' => $isHere])>{{ $lesson->name }}</a>
                @else
                    <span @class(['font-semibold text-(--heading)' => $isHere, 'muted' => ! $isHere])>{{ $lesson->name }}</span>
                @endif
                @if ($descriptions)
                    <span class="block">{{ $lesson->description }}</span>
                @endif
                <span class="muted block text-base">
                    {{ match (true) {
                        $lesson->id === $currentId => $finished ? 'You are here, already finished' : 'You are here',
                        $finished => 'Finished',
                        $isHere => 'Your next lesson',
                        $open => 'Open',
                        default => "Opens after {$previous}",
                    } }}
                </span>
            </span>
        </li>
    @endforeach
    @if ($course->project)
        <li class="step grid grid-cols-[1.25rem_1fr] gap-4 py-3" @if (session('completed') === $course->id) data-just @endif>
            <span aria-hidden="true" @class([$dot, $filled => $isCompleted, $brass => $allFinished && ! $isCompleted, $hollow => ! $allFinished && ! $isCompleted])>
                @if ($isCompleted)
                    <svg viewBox="0 0 12 12" class="size-3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6.5 5 9l5-6"/></svg>
                @endif
            </span>
            <span>
                @if ($allFinished)
                    <a href="{{ route('myCourse.show', $course) }}#project" class="link font-semibold">Final project</a>
                @else
                    <span class="muted">Final project</span>
                @endif
                <span class="muted block text-base">{{ $isCompleted ? 'Completed' : ($allFinished ? 'Your next step' : 'Opens after the last lesson') }}</span>
            </span>
        </li>
    @endif
</ol>
