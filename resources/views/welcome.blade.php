<x-app-layout title="Classes with a coach, lesson by lesson" public>
    <div class="grid items-end gap-x-10 gap-y-8 px-5 pt-6 sm:px-0 sm:pt-10 @4xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
        <div class="@4xl:pb-14">
            <h1 class="sm:text-6xl"><span class="block">Join a class.</span> <span class="block">Do the next lesson.</span></h1>
            <p class="mt-6 max-w-xl text-lg">Small classes with a coach. Every course opens one lesson at a time, so you always know what to do next.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <x-button :href="route('dashboard')" variant="brass" icon="today">Go to my page</x-button>
                @else
                    <x-button :href="route('register')" variant="brass">Register</x-button>
                    <x-button :href="route('login')" variant="quiet">Log in</x-button>
                @endauth
            </div>
        </div>
        <x-desk class="mx-auto w-full max-w-72 sm:max-w-md" />
    </div>

    {{-- A lesson you can try. x-text shows the words as text, never as HTML. --}}
    <section class="sheet lamp grid gap-x-16 gap-y-8 grid-cols-[minmax(0,1fr)] @4xl:grid-cols-[repeat(2,minmax(0,1fr))]" x-data="{ words: 'My first page' }">
        <div>
            <h2 class="text-3xl">Try a small lesson now</h2>
            <p class="mt-4 max-w-prose">A web page starts with a heading. In HTML, you write it between two tags. Change the words and watch the page.</p>
            <label for="heading" class="mt-6 block font-semibold">Your heading</label>
            <input id="heading" type="text" x-model="words" value="My first page" maxlength="60" autocomplete="off" class="control text-lg">
            <p class="mt-5 overflow-x-auto whitespace-nowrap rounded-md bg-ink px-4 py-3 font-mono text-base text-lit"><span class="text-brass">&lt;h1&gt;</span><span x-text="words">My first page</span><span class="text-brass">&lt;/h1&gt;</span></p>
        </div>
        <div class="flex min-h-56 flex-col overflow-hidden rounded-md border border-soft bg-white">
            <p class="border-b border-crease px-4 py-2 text-base text-soft">my-page.html</p>
            <p class="p-6 font-serif text-4xl font-semibold break-words" aria-live="polite" x-text="words || 'Type a heading'">My first page</p>
        </div>
    </section>

    <div class="grid gap-x-16 gap-y-12 px-5 py-12 sm:px-10 @4xl:grid-cols-2 @4xl:px-16 @4xl:py-16">
        <section>
            <h2>How it works</h2>
            <ol class="mt-5 list-decimal space-y-4 pl-6 marker:font-semibold marker:text-brass">
                <li class="pl-2">Register with your name and email.</li>
                <li class="pl-2">An admin approves you, and you set a password.</li>
                <li class="pl-2">Choose a class in the calendar. Some are free.</li>
                <li class="pl-2">Finish the lessons in order, then answer the final project.</li>
            </ol>
        </section>
        <section>
            <h2>Next classes</h2>
            @if ($classes->isEmpty())
                <p class="mt-5 border-t border-seam pt-5">New classes are being planned. Register now to join them when they open.</p>
            @else
                <ul class="mt-5">
                    @foreach ($classes as $class)
                        <x-book :number="$class->id" :title="$class->name">
                            <p>With {{ $class->coach->name }}, from {{ $class->start->format('j F') }}<br>{{ $class->priceLabel() }}, {{ $class->seats > 0 ? $class->seats.' '.Str::plural('seat', $class->seats).' left' : 'full' }}</p>
                        </x-book>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
