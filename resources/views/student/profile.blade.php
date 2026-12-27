<x-app-layout title="Profile">
    <section class="sheet">
        <h1>{{ auth()->user()->name }}</h1>
        <p class="muted mt-3">{{ auth()->user()->email }}. <a href="{{ route('profile.edit') }}" class="link">Change your details</a></p>

        <h2 class="mt-12 mb-2">Completed courses</h2>
        @if ($courses->isNotEmpty())
            <p class="muted mb-5">Open a book to see its certificate.</p>
        @endif
        @if ($courses->isEmpty())
            <x-empty title="No completed courses yet">A course is completed when you finish its lessons and, if it has one, the final project.
                <x-slot:action><x-button :href="route('dashboard')">Go to my next lesson</x-button></x-slot:action>
            </x-empty>
        @else
            <ul>
                @foreach ($courses as $course)
                    <x-book kind="course" :number="$course->id" :title="$course->name" :href="route('certificate', $course)">
                        <p>{{ $course->classe->name }}</p>
                        @if ($course->pivot->completed_at)
                            <p>Completed on {{ Illuminate\Support\Carbon::parse($course->pivot->completed_at)->format('j F Y') }}</p>
                        @endif
                    </x-book>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
