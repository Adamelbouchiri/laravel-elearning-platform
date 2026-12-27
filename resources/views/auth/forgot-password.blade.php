<x-app-layout title="Reset your password" narrow>
    <section class="sheet sm:px-12">
        <h1>Reset your password</h1>
        <p class="mt-4">Enter your email and we send you a link to choose a new password.</p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-8 grid gap-5">
            @csrf
            <x-field label="Email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-button data-busy="Sending…">Send the link</x-button>
        </form>
        <p class="mt-8"><a href="{{ route('login') }}" class="link">Back to log in</a></p>
    </section>
</x-app-layout>
