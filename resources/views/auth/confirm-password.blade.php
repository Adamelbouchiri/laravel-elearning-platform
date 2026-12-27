<x-app-layout title="Confirm your password" narrow>
    <section class="sheet sm:px-12">
        <h1>Confirm your password</h1>
        <p class="mt-4">Enter your password once more to continue.</p>
        <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 grid gap-5">
            @csrf
            <x-field label="Password" name="password" type="password" required autofocus autocomplete="current-password" />
            <x-button data-busy="Checking…">Continue</x-button>
        </form>
    </section>
</x-app-layout>
