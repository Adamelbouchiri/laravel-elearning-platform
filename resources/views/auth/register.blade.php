<x-app-layout title="Register" narrow>
    <x-desk class="mx-auto max-w-64 max-sm:hidden" />
    <section class="sheet sm:px-12">
        <h1>Register</h1>
        <p class="mt-4">We check every registration. After that, you get an email with a link to set your password.</p>
        <form method="POST" action="{{ route('register') }}" class="mt-8 grid gap-5">
            @csrf
            <x-field label="Name" name="name" :value="old('name')" required autofocus autocomplete="name" maxlength="255" hint="Your coach and other people see this name" />
            <x-field label="Email" name="email" type="email" :value="old('email')" required autocomplete="username" maxlength="255" />
            <x-button data-busy="Registering…">Register</x-button>
        </form>
        <p class="mt-8">Already registered? <a href="{{ route('login') }}" class="link">Log in</a></p>
    </section>
</x-app-layout>
