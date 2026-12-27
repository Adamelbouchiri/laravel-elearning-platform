<x-app-layout :title="$class->name">
    <x-back :href="route('userClasses.show')">My classes</x-back>
    <section class="sheet">
        <h1>{{ $class->name }}</h1>
        <p class="mt-4">With coach {{ $class->coach->name }}, from {{ $class->start->format('j F Y, H:i') }} to {{ $class->end->format('j F Y, H:i') }}</p>

        <h2 class="mt-12 mb-4">Courses</h2>
        @if ($class->courses->isEmpty())
            <x-empty title="No courses yet">Your coach is still preparing this class. Come back when it starts.</x-empty>
        @else
            <ul class="rows">
                @foreach ($class->courses as $course)
                    <li class="grid gap-x-12 gap-y-3 sm:grid-cols-[1.5fr_1fr]">
                        <h3><a href="{{ route('myCourse.show', $course) }}" class="link">{{ $course->name }}</a></h3>
                        <x-progress :label="'Progress in '.$course->name"
                            :done="$course->lessons->whereIn('id', $finishedIds)->count()" :total="$course->lessons->count()" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
