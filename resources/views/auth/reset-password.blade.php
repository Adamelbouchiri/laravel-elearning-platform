<x-app-layout title="Choose a new password" narrow>
    <section class="sheet sm:px-12">
        <h1>Choose a new password</h1>
        <form method="POST" action="{{ route('password.store') }}" class="mt-8 grid gap-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-field label="Email" name="email" type="email" :value="old('email', $request->email)" required autocomplete="username" />
            <x-field label="New password" name="password" type="password" required autofocus autocomplete="new-password" hint="At least 8 characters" />
            <x-field label="New password again" name="password_confirmation" type="password" required autocomplete="new-password" />
            <x-button data-busy="Saving…">Save password</x-button>
        </form>
    </section>
</x-app-layout>
