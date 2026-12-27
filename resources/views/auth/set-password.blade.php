<x-app-layout title="Set your password" narrow>
    <section class="sheet sm:px-12">
        <h1>Set your password</h1>
        <p class="mt-4">For {{ $email }}. After this you can log in.</p>
        <form method="POST" action="{{ $action }}" class="mt-8 grid gap-5">
            @csrf
            {{-- Lets password managers save the right account. --}}
            <input type="email" value="{{ $email }}" autocomplete="username" readonly hidden>
            <x-field label="Password" name="password" type="password" required autofocus autocomplete="new-password" hint="At least 8 characters" />
            <x-field label="Password again" name="password_confirmation" type="password" required autocomplete="new-password" />
            <x-button data-busy="Saving…">Set password</x-button>
        </form>
    </section>
</x-app-layout>
