<x-app-layout title="Master classes">
    <section class="sheet">
        <h1>Master classes</h1>
        <p class="mt-4 mb-6 max-w-prose">Live sessions with a coach, open to everyone.</p>
        @can('create', App\Models\MasterClass::class)
            <details class="mb-8 max-w-2xl" @if ($errors->hasAny(['start', 'end'])) open @endif>
                <summary>Add a master class</summary>
                <form method="POST" action="{{ route('masterClasses.store') }}" class="mt-4 grid gap-5 sm:grid-cols-2">
                    @csrf
                    <x-field label="Starts" name="start" type="datetime-local" :value="old('start')" :min="now()->format('Y-m-d\T00:00')" required />
                    <x-field label="Ends" name="end" type="datetime-local" :value="old('end')" required />
                    <div class="sm:col-span-2"><x-button data-busy="Adding…">Add master class</x-button></div>
                </form>
            </details>
        @endcan
        <x-calendar :url="route('masterClasses.create')" key="MasterClasses" empty="No master classes in these weeks. Look at another month."
            details="(event) => [event.start, event.end].filter(Boolean).map((time) => time?.toLocaleTimeString('en-GB', { timeStyle: 'short' })).join(' to ')" />
    </section>
</x-app-layout>
