<x-app-layout title="Find a class">
    <section class="sheet">
        <h1>Find a class</h1>
        <p class="mt-4 mb-6 max-w-prose">Select a class to see the details and join it. You pay for paid classes at Stripe, and your seat is kept while you do.</p>
        <x-calendar :url="route('calendar.create')" key="classes" empty="No classes in these weeks. Look at another month."
            details="(event) => event.extendedProps.joined ? 'You joined' : `${event.extendedProps.price}, ${event.extendedProps.seats} left`" />
    </section>

    <div x-data="{ item: null, when: (date) => date?.toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'short' }) }"
        x-on:calendar-open.window="item = $event.detail; $nextTick(() => $refs.dialog.showModal())">
        <x-dialog id="class-details" x-ref="dialog">
            <x-slot:title><span x-text="item?.title"></span></x-slot:title>
            <dl class="mt-5 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 [&_dt]:text-soft">
                <dt>Coach</dt><dd x-text="item?.coach"></dd>
                <dt>Starts</dt><dd x-text="when(item?.start)"></dd>
                <dt>Ends</dt><dd x-text="when(item?.end)"></dd>
                <dt>Price</dt><dd x-text="item?.price"></dd>
                <dt>Seats left</dt><dd x-text="item?.seats"></dd>
            </dl>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <template x-if="item?.joined">
                    <a x-bind:href="@js(route('myClass.show', ':id')).replace(':id', item.id)" class="link mr-2 font-semibold">You are in this class. Open it</a>
                </template>
                <template x-if="item && ! item.joined && item.seats < 1">
                    <p class="mr-2 font-semibold">This class is full.</p>
                </template>
                <template x-if="item && ! item.joined && item.seats > 0 && ! item.premium">
                    <form method="POST" action="{{ route('classe.join') }}">
                        @csrf
                        <input type="hidden" name="class_id" x-bind:value="item.id">
                        <x-button data-busy="Joining…">Join this class</x-button>
                    </form>
                </template>
                <template x-if="item && ! item.joined && item.seats > 0 && item.premium">
                    <form method="POST" x-bind:action="@js(route('classe.pay', ':id')).replace(':id', item.id)">
                        @csrf
                        <x-button data-busy="Opening Stripe…"><span x-text="`Pay ${item.price} and join`"></span></x-button>
                    </form>
                </template>
                <form method="dialog"><x-button variant="quiet">Close</x-button></form>
            </div>
        </x-dialog>
    </div>
</x-app-layout>
