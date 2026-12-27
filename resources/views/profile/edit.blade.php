<x-app-layout title="Settings">
    <section class="sheet">
        <h1>Settings</h1>
        <div class="mt-10 grid gap-x-16 gap-y-12 @4xl:grid-cols-2">
            <section>
                <h2>Your details</h2>
                <form method="POST" action="{{ route('profile.update') }}" class="mt-5 grid gap-5">
                    @csrf
                    @method('patch')
                    <x-field label="Name" name="name" :value="old('name', $user->name)" required autocomplete="name" maxlength="255" />
                    <x-field label="Email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" maxlength="255" />
                    <div class="flex items-center gap-4">
                        <x-button data-busy="Saving…">Save details</x-button>
                        @if (session('status') === 'profile-updated')
                            <p role="status">Details saved.</p>
                        @endif
                    </div>
                </form>
            </section>

            <section>
                <h2>Password</h2>
                <form method="POST" action="{{ route('password.update') }}" class="mt-5 grid gap-5">
                    @csrf
                    @method('put')
                    <x-field label="Current password" name="current_password" type="password" bag="updatePassword" required autocomplete="current-password" />
                    <x-field label="New password" name="password" id="new-password" type="password" bag="updatePassword" required autocomplete="new-password" hint="At least 8 characters" />
                    <x-field label="New password again" name="password_confirmation" type="password" bag="updatePassword" required autocomplete="new-password" />
                    <div class="flex items-center gap-4">
                        <x-button data-busy="Saving…">Save password</x-button>
                        @if (session('status') === 'password-updated')
                            <p role="status">Password saved.</p>
                        @endif
                    </div>
                </form>
            </section>

            <section class="border-t border-crease pt-8 @4xl:col-span-2" x-data @if ($errors->userDeletion->isNotEmpty()) x-init="$refs.dialog.showModal()" @endif>
                <h2>Delete your account</h2>
                <p class="mt-2 max-w-prose">This removes your account and your progress for good.</p>
                <x-button type="button" variant="danger" class="mt-5" x-on:click="$refs.dialog.showModal()">Delete account</x-button>

                <x-dialog id="delete-account" x-ref="dialog">
                    <x-slot:title>Delete your account?</x-slot:title>
                    <p class="mt-3">You lose your classes and your progress. This cannot be undone.</p>
                    <form method="POST" action="{{ route('profile.destroy') }}" class="mt-6" id="delete-form">
                        @csrf
                        @method('delete')
                        <x-field label="Your password" name="password" type="password" bag="userDeletion" required autocomplete="current-password" />
                    </form>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <x-button variant="danger" form="delete-form" data-busy="Deleting…">Delete account</x-button>
                        <form method="dialog"><x-button variant="quiet">Keep my account</x-button></form>
                    </div>
                </x-dialog>
            </section>
        </div>
    </section>
</x-app-layout>
