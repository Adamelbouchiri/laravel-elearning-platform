<x-app-layout :title="$class->name">
    <x-back :href="route('userClasses.show')">My classes</x-back>
    <section class="sheet">
        <x-cover :number="$class->id" :title="$class->name">
            <p class="mt-4">With coach {{ $class->coach->name }}, from {{ $class->start->format('j F Y, H:i') }} to {{ $class->end->format('j F Y, H:i') }}</p>
        </x-cover>

        <h2 class="mb-4">Courses</h2>
        @if ($class->courses->isEmpty())
            <x-empty title="No courses yet">Your coach is still preparing this class. Come back when it starts.</x-empty>
        @else
            <ul>
                @foreach ($class->courses as $course)
                    <x-book kind="course" :number="$course->id" :title="$course->name" :href="route('myCourse.show', $course)">
                        <x-progress :label="'Progress in '.$course->name"
                            :done="$course->lessons->whereIn('id', $finishedIds)->count()" :total="$course->lessons->count()" />
                    </x-book>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
