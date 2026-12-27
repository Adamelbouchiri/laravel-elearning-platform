<x-app-layout title="My classes">
    <section class="sheet">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1>My classes</h1>
            <x-button :href="route('coach.show')" icon="new">New class</x-button>
        </div>
        @if ($classes->isEmpty())
            <x-empty title="You have no classes yet" class="mt-6">Create a class first. Then add courses, and lessons to each course.</x-empty>
        @else
            <ul class="mt-8">
                @foreach ($classes as $class)
                    <x-book :number="$class->id" :title="$class->name" :href="route('classe.show', $class)" level="h2">
                        <div class="grid gap-x-12 gap-y-1 sm:grid-cols-[1.5fr_1fr]">
                            <p>{{ $class->start->format('j F Y') }} to {{ $class->end->format('j F Y') }}</p>
                            <p>{{ $class->priceLabel() }}, {{ $class->courses_count }} {{ Str::plural('course', $class->courses_count) }}<br>
                            {{ $class->users_count }} {{ Str::plural('student', $class->users_count) }}, {{ $class->seats }} {{ Str::plural('seat', $class->seats) }} left</p>
                        </div>
                    </x-book>
                @endforeach
            </ul>
            {{ $classes->links() }}
        @endif
    </section>
</x-app-layout>
