<x-app-layout title="Log in" narrow>
    <x-desk class="mx-auto max-w-64 max-sm:hidden" />
    <section class="sheet sm:px-12">
        <h1>Log in</h1>
        <form method="POST" action="{{ route('login') }}" class="mt-8 grid gap-5">
            @csrf
            <x-field label="Email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
            <label class="flex min-h-11 items-center gap-3">
                <input type="checkbox" name="remember" class="size-5 rounded border-soft text-room focus:ring-room">
                Keep me logged in
            </label>
            <x-button data-busy="Logging in…">Log in</x-button>
        </form>
        <p class="mt-8"><a href="{{ route('password.request') }}" class="link">Forgot your password?</a></p>
        <p class="mt-2">No account yet? <a href="{{ route('register') }}" class="link">Register</a></p>
    </section>
</x-app-layout>
