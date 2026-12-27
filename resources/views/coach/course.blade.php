@php
    $maxMb = intdiv(config('lessons.max_upload_kb'), 1024);
@endphp
<x-app-layout :title="$course->name">
    <x-back :href="route('classe.show', $course->classe_id)">{{ $course->classe->name }}</x-back>
    <section class="sheet">
        <x-cover kind="course" :number="$course->id" :title="$course->name" />
        <details class="max-w-md" @if ($errors->rename->isNotEmpty()) open @endif>
            <summary>Rename this course</summary>
            <form method="POST" action="{{ route('course.update', $course) }}" class="mt-3">
                @csrf
                @method('patch')
                <x-field label="Course name" name="name" id="course-name" bag="rename" :value="$course->name" required maxlength="255" />
                <x-button variant="quiet" class="mt-4" data-busy="Saving…">Save name</x-button>
            </form>
        </details>

        <div class="mt-10 grid gap-x-16 gap-y-12 grid-cols-[minmax(0,1fr)] @4xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
            <section>
                <h2 class="mb-4">Lessons</h2>
                @if ($course->lessons->isEmpty())
                    <x-empty title="No lessons yet">Add a video, an image or a PDF. Students open the lessons in the order you see here.</x-empty>
                @else
                    <ol class="rows">
                        @foreach ($course->lessons as $lesson)
                            <li class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <h3><a href="{{ route('lesson.show', $lesson) }}" class="link">{{ $lesson->name }}</a></h3>
                                    <p class="muted">{{ $lesson->description }}</p>
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    @foreach (['up' => ['M8 13V3M4 7l4-4 4 4', $loop->first], 'down' => ['M8 3v10m4-4-4 4-4-4', $loop->last]] as $direction => [$path, $disabled])
                                        <form method="POST" action="{{ route('lesson.move', $lesson) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="{{ $direction }}">
                                            <button @disabled($disabled) aria-label="Move {{ $lesson->name }} {{ $direction }}" data-busy="…"
                                                class="flex size-11 items-center justify-center rounded-full border border-soft hover:border-ink disabled:border-crease disabled:text-crease">
                                                <svg aria-hidden="true" viewBox="0 0 16 16" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <div class="border-t border-crease pt-8">
                    <h3>Add a lesson</h3>
                    <form method="POST" action="{{ route('lesson.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-5">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                        <x-field label="Lesson name" name="name" id="lesson-name" :value="old('name')" required maxlength="255" />
                        <x-field label="What students learn" name="description" :value="old('description')" required maxlength="255" />
                        <x-field label="File" name="content" type="file" required accept=".pdf,.jpg,.jpeg,.png,.mp4,.webm" :data-max-kb="config('lessons.max_upload_kb')"
                            :hint="'MP4, WebM, PDF, JPG or PNG, up to '.$maxMb.' MB'" />
                        <div><x-button data-busy="Uploading…">Add lesson</x-button></div>
                    </form>
                </div>
            </section>

            <section>
                <h2>Final project</h2>
                <p class="muted mt-2">One question that students answer after the last lesson. The right answer completes the course.</p>
                <form method="POST" action="{{ $course->project ? route('course.projectUpdate', $course) : route('course.projectStore') }}" class="mt-5 grid gap-5">
                    @csrf
                    @if ($course->project)
                        @method('patch')
                    @else
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                    @endif
                    <x-field label="Question" name="question" :value="old('question', $course->project?->question)" required maxlength="255" />
                    <x-field label="Right answer" name="answer" :value="old('answer', $course->project?->answer)" required maxlength="255" autocomplete="off" hint="Students have to type exactly this" />
                    <div class="flex flex-wrap items-center gap-4">
                        <x-button variant="quiet" data-busy="Saving…">{{ $course->project ? 'Save project' : 'Add project' }}</x-button>
                        @if ($course->project)
                            <a href="{{ route('course.answers', $course) }}" class="link">See the answers of students</a>
                        @endif
                    </div>
                </form>
            </section>
        </div>
    </section>
</x-app-layout>
