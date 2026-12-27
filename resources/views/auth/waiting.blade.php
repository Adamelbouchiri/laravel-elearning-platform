<x-app-layout title="Waiting for approval" narrow>
    <x-desk class="mx-auto max-w-64" />
    <section class="sheet sm:px-12">
        <h1>Your registration is in</h1>
        <p class="mt-5">An admin looks at it next. When you are approved, you get an email with a link to set your password. There is nothing else to do now.</p>
        @if (config('app.contact_email'))
            <p class="mt-5">Any questions? Write to <a href="mailto:{{ config('app.contact_email') }}" class="link">{{ config('app.contact_email') }}</a>.</p>
        @endif
        <x-button :href="route('home')" variant="quiet" class="mt-8">Back to the start page</x-button>
    </section>
</x-app-layout>
