<x-app-layout title="My classes">
    <section class="sheet">
        <h1>My classes</h1>
        @if ($classes->isEmpty())
            <x-empty title="You have not joined a class yet" class="mt-6">
                Choose one in the calendar. Your lessons appear here right after you join.
                <x-slot:action><x-button :href="route('classesCalendar.show')">Find a class</x-button></x-slot:action>
            </x-empty>
        @else
            <ul class="rows mt-8">
                @foreach ($classes as $class)
                    <li class="grid gap-x-12 gap-y-3 sm:grid-cols-[1.5fr_1fr]">
                        <div>
                            <h2><a href="{{ route('myClass.show', $class) }}" class="link">{{ $class->name }}</a></h2>
                            <p class="muted mt-1">Coach {{ $class->coach->name }}, {{ $class->start->format('j F Y') }} to {{ $class->end->format('j F Y') }}</p>
                        </div>
                        <x-progress :label="'Progress in '.$class->name"
                            :done="$class->courses->flatMap->lessons->whereIn('id', $finishedIds)->count()"
                            :total="$class->courses->flatMap->lessons->count()" />
                    </li>
                @endforeach
            </ul>
            {{ $classes->links() }}
        @endif
    </section>
</x-app-layout>
