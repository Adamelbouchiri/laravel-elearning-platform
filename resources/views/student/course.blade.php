<x-app-layout :title="$course->name">
    <x-back :href="route('myClass.show', $course->classe)">{{ $course->classe->name }}</x-back>
    <section class="sheet">
        <x-cover kind="course" :number="$course->id" :title="$course->name">
        @if ($isCompleted)
            <p class="mt-4" @if (session('completed') === $course->id) data-celebrate @endif><x-badge tone="done">Course completed</x-badge></p>
        @endif
        @if ($course->lessons->isNotEmpty())
            <x-progress class="mt-5" :label="'Progress in '.$course->name" :done="count($finishedIds)" :total="$course->lessons->count()" />
        @endif
        @if ($isCompleted)
            <x-button :href="route('certificate', $course)" icon="profile" class="mt-6">See your certificate</x-button>
        @endif
        </x-cover>

        @if ($course->lessons->isEmpty())
            <x-empty title="No lessons yet" class="mt-6">Your coach has not added lessons to this course. They appear here when they are ready.</x-empty>
        @else
            <div class="grid grid-cols-[minmax(0,1fr)] gap-x-16 gap-y-8 @4xl:grid-cols-[repeat(2,minmax(0,1fr))]">
                <x-steps :course="$course" :finished-ids="$finishedIds" :is-completed="$isCompleted" descriptions />

                @if ($projectIsOpen && $course->project)
                    <div id="project" class="scroll-mt-8 border-t border-crease pt-8 @4xl:border-t-0 @4xl:pt-3">
                        <h2>Final project</h2>
                        <p class="mt-4 font-serif text-xl">{{ Str::finish($course->project->question, '?') }}</p>
                        @if ($isCompleted)
                            <p class="mt-4">You completed this course, so there is nothing left to answer.</p>
                        @else
                            <form method="POST" action="{{ route('course.checkProject') }}" class="mt-6">
                                @csrf
                                <input type="hidden" name="course_id" value="{{ $course->id }}">
                                <x-field label="Your answer" name="answer" :value="old('answer')" required maxlength="255" autocomplete="off"
                                    hint="Your coach can see your answers. Capital letters count." />
                                <x-button class="mt-5" data-busy="Checking…">Check my answer</x-button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </section>
</x-app-layout>
