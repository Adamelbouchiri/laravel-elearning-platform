<x-app-layout title="New class">
    <section class="sheet">
        <h1>New class</h1>
        <form method="POST" action="{{ route('class.store') }}" class="mt-8 grid max-w-2xl gap-6 sm:grid-cols-2" x-data="{ premium: @js(old('premium', '0')) }">
            @csrf
            <x-field label="Name" name="name" :value="old('name')" required maxlength="255" class="sm:col-span-2" />
            <x-field label="Seats" name="seats" type="number" min="1" max="10" :value="old('seats')" required hint="From 1 to 10 students" />
            <x-field label="Access" name="premium" as="select" x-model="premium">
                <option value="0">Free</option>
                <option value="1">Paid</option>
            </x-field>
            <div x-show="premium === '1'" class="sm:col-span-2 sm:w-1/2">
                <x-field :label="'Price in '.strtoupper(config('stripe.currency'))" name="price" type="number" min="0.5" max="9999.99" step="0.01" inputmode="decimal" :value="old('price')"
                    x-bind:required="premium === '1'" hint="For example 45.00. Needed for a paid class." />
            </div>
            <x-field label="Starts" name="startTime" type="datetime-local" :min="now()->format('Y-m-d\T00:00')" :value="old('startTime')" required />
            <x-field label="Ends" name="endTime" type="datetime-local" :value="old('endTime')" required />
            <div class="sm:col-span-2"><x-button data-busy="Creating…">Create class</x-button></div>
        </form>
    </section>
</x-app-layout>
