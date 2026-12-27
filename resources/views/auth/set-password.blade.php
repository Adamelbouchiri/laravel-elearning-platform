<x-guest-layout>
    <h1 class="text-2xl text-zinc-700 font-semibold mb-2">Set your password</h1>
    <p class="text-sm text-gray-600 mb-4">For {{ $email }}</p>

    <form method="POST" action="{{ $action }}">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>{{ __('Set password') }}</x-primary-button>
        </div>
    </form>
</x-guest-layout>
