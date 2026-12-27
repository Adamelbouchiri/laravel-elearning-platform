<x-app-layout title="My classes">
    <section class="sheet">
        <h1>My classes</h1>
        @if ($classes->isEmpty())
            <x-empty title="You have not joined a class yet" class="mt-6">
                Choose one in the calendar. Your lessons appear here right after you join.
                <x-slot:action><x-button :href="route('classesCalendar.show')">Find a class</x-button></x-slot:action>
            </x-empty>
        @else
            <ul class="mt-8">
                @foreach ($classes as $class)
                    <x-book :number="$class->id" :title="$class->name" :href="route('myClass.show', $class)" level="h2">
                        <div class="grid items-end gap-x-12 gap-y-2 sm:grid-cols-[1.5fr_1fr]">
                            <p>Coach {{ $class->coach->name }}, {{ $class->start->format('j F Y') }} to {{ $class->end->format('j F Y') }}</p>
                            <x-progress :label="'Progress in '.$class->name"
                                :done="$class->courses->flatMap->lessons->whereIn('id', $finishedIds)->count()"
                                :total="$class->courses->flatMap->lessons->count()" />
                        </div>
                    </x-book>
                @endforeach
            </ul>
            {{ $classes->links() }}
        @endif
    </section>
</x-app-layout>
