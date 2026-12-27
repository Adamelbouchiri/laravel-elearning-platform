<x-app-layout title="Today">
    @if ($next)
        @php
            ['class' => $class, 'course' => $course, 'lesson' => $lesson] = $next;
            $position = $lesson ? $course->lessons->search($lesson) + 1 : null;
        @endphp
        <section class="sheet lamp grid gap-x-16 gap-y-8 grid-cols-[minmax(0,1fr)] lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <div>
                <p class="muted"><span data-greeting>{{ $finishedIds ? 'Welcome back' : 'Welcome' }}</span>, {{ auth()->user()->name }}. {{ $finishedIds ? 'Continue with' : 'Start with' }}</p>
                <h1 class="mt-3 sm:text-6xl">{{ $lesson->name ?? 'Final project' }}</h1>
                @if ($lesson)
                    <p class="mt-5 max-w-prose">{{ $lesson->description }}</p>
                    <p class="muted mt-1">Lesson {{ $position }} of {{ $course->lessons->count() }} in {{ $course->name }}, from your class {{ $class->name }}</p>
                    <x-button :href="route('myLesson.show', $lesson)" class="mt-8 w-full text-lg sm:w-auto sm:px-8 sm:py-3.5">{{ $finishedIds ? 'Continue the lesson' : 'Open the lesson' }}</x-button>
                @else
                    <p class="mt-5 max-w-prose">You finished every lesson of {{ $course->name }}. One question is left to complete the course.</p>
                    <x-button :href="route('myCourse.show', $course).'#project'" class="mt-8 w-full text-lg sm:w-auto sm:px-8 sm:py-3.5">Open the final project</x-button>
                @endif
            </div>
            <x-steps :course="$course" :finished-ids="$finishedIds" class="border-t border-crease pt-4 lg:border-0 lg:pt-0" />
        </section>
    @else
        <x-desk class="mx-auto max-w-72 px-5 sm:mr-16 sm:ml-auto sm:max-w-80 sm:px-0" />
        <section class="sheet lamp">
            <p class="muted"><span data-greeting>Welcome</span>, {{ auth()->user()->name }}.</p>
            @if ($classes->isEmpty())
                <h1 class="mt-3">Choose your first class</h1>
                <p class="mt-5 max-w-prose">Your lessons appear here as soon as you join a class. Some classes are free, others are paid.</p>
            @else
                <h1 class="mt-3">You are up to date</h1>
                <p class="mt-5 max-w-prose">There is no unfinished lesson in your classes. New lessons appear here when your coach adds them.</p>
            @endif
            <x-button :href="route('classesCalendar.show')" class="mt-8">Find a class</x-button>
        </section>
    @endif

    <div class="grid gap-x-16 gap-y-10 px-5 py-10 sm:px-10 lg:grid-cols-[1.35fr_1fr] lg:px-16 lg:py-14">
        @if ($classes->isNotEmpty())
            <section>
                <h2 class="mb-4">My classes</h2>
                <ul>
                    @foreach ($classes->take(4) as $class)
                        <x-book :number="$class->id" :title="$class->name" :href="route('myClass.show', $class)">
                            <p>Coach {{ $class->coach->name }}, {{ $class->start->isFuture() ? 'starts '.$class->start->format('j F') : 'until '.$class->end->format('j F') }}</p>
                            <x-progress class="mt-2" :label="'Progress in '.$class->name"
                                :done="$class->courses->flatMap->lessons->whereIn('id', $finishedIds)->count()"
                                :total="$class->courses->flatMap->lessons->count()" />
                        </x-book>
                    @endforeach
                </ul>
                @if ($classes->count() > 4)
                    <p class="mt-5"><a href="{{ route('userClasses.show') }}" class="link">All my classes</a></p>
                @endif
            </section>
        @endif
        <section>
            <h2 class="mb-4">Coming up</h2>
            @if ($masterClasses->isEmpty())
                <p class="border-t border-seam pt-5">No master classes are planned right now.</p>
            @else
                <ul class="rows">
                    @foreach ($masterClasses as $masterClass)
                        <li>
                            <h3>Master class with {{ $masterClass->name }}</h3>
                            <p>{{ $masterClass->start->format('l j F, H:i') }} to {{ $masterClass->end->isSameDay($masterClass->start) ? $masterClass->end->format('H:i') : $masterClass->end->format('l j F, H:i') }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
