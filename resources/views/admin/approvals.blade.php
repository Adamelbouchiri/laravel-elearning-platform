<x-app-layout title="Approvals">
    <section class="sheet">
        <h1>Waiting for approval</h1>
        @if ($users->isEmpty())
            <x-empty title="Nobody is waiting" class="mt-6">New registrations appear here.
                <x-slot:action><x-button :href="route('admin.allUsers')" variant="quiet">See all users</x-button></x-slot:action>
            </x-empty>
        @else
            <p class="mt-4 max-w-prose">Approve a person to send them a link to set a password. The longest waiting come first.</p>
            <ul class="rows mt-8">
                @foreach ($users as $user)
                    <li class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
                        <div class="min-w-0 break-words">
                            <h2 class="text-xl">{{ $user->name }}</h2>
                            <p>{{ $user->email }}</p>
                            <p class="muted">Registered on {{ $user->created_at->format('j F Y') }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.approveUser', $user) }}">
                            @csrf
                            <x-button data-busy="Approving…" aria-label="Approve {{ $user->name }}">Approve</x-button>
                        </form>
                    </li>
                @endforeach
            </ul>
            {{ $users->links() }}
        @endif
    </section>
</x-app-layout>
