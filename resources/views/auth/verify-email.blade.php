<x-app-layout title="Confirm your email" narrow>
    <section class="sheet sm:px-12">
        <h1>Confirm your email</h1>
        <p class="mt-4">We sent a link to {{ auth()->user()->email }}. Open it to continue.</p>
        @if (session('status') === 'verification-link-sent')
            <p class="mt-4 font-semibold" role="status">We sent a new link.</p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
            @csrf
            <x-button data-busy="Sending…">Send the link again</x-button>
        </form>
    </section>
</x-app-layout>
