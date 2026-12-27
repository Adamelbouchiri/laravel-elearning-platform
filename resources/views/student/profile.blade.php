<x-app-layout title="Profile">
    <section class="sheet">
        <h1>{{ auth()->user()->name }}</h1>
        <p class="muted mt-3">{{ auth()->user()->email }}. <a href="{{ route('profile.edit') }}" class="link">Change your details</a></p>

        <h2 class="mt-12 mb-4">Completed courses</h2>
        @if ($courses->isEmpty())
            <x-empty title="No completed courses yet">A course is completed when you finish its lessons and, if it has one, the final project.
                <x-slot:action><x-button :href="route('dashboard')">Go to my next lesson</x-button></x-slot:action>
            </x-empty>
        @else
            <ul class="rows">
                @foreach ($courses as $course)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-1">
                        <div>
                            <h3><a href="{{ route('myCourse.show', $course) }}" class="link">{{ $course->name }}</a></h3>
                            <p class="muted">{{ $course->classe->name }}</p>
                        </div>
                        @if ($course->pivot->completed_at)
                            <p>Completed on {{ Illuminate\Support\Carbon::parse($course->pivot->completed_at)->format('j F Y') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
