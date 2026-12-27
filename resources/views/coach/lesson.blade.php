<x-app-layout :title="$lesson->name">
    <x-back :href="route('course.show', $lesson->course_id)">{{ $lesson->course->name }}</x-back>
    <section class="sheet grid gap-x-16 gap-y-12 grid-cols-[minmax(0,1fr)] @4xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <div>
            <h1>{{ $lesson->name }}</h1>
            <p class="mt-4 max-w-prose">{{ $lesson->description }}</p>
            <x-lesson-file :lesson="$lesson" class="mt-8" />
        </div>
        <div>
            <h2>Edit this lesson</h2>
            <form method="POST" action="{{ route('lesson.update', $lesson) }}" enctype="multipart/form-data" class="mt-5 grid gap-5">
                @csrf
                @method('patch')
                <x-field label="Lesson name" name="name" :value="old('name', $lesson->name)" required maxlength="255" />
                <x-field label="What students learn" name="description" :value="old('description', $lesson->description)" required maxlength="255" />
                <x-field label="New file" name="content" type="file" accept=".pdf,.jpg,.jpeg,.png,.mp4,.webm" :data-max-kb="config('lessons.max_upload_kb')"
                    :hint="'Leave empty to keep the file. Up to '.intdiv(config('lessons.max_upload_kb'), 1024).' MB.'" />
                <div><x-button data-busy="Saving…">Save lesson</x-button></div>
            </form>
        </div>
    </section>
</x-app-layout>
