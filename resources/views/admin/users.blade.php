<x-app-layout title="All users">
    <section class="sheet">
        <h1>All users</h1>
        <form method="GET" action="{{ route('admin.allUsers') }}" role="search" class="mt-8 flex max-w-xl flex-wrap items-end gap-3">
            <x-field label="Search by name or email" name="search" type="search" :value="$search" class="min-w-52 flex-1" />
            <x-button data-busy="Searching…">Search</x-button>
        </form>

        @if ($users->isEmpty())
            <x-empty :title="$search === '' ? 'No users yet' : 'Nobody found for “'.$search.'”'" class="mt-6">
                {{ $search === '' ? 'People appear here after you approve them.' : 'Check the spelling, or search for a part of the name.' }}
                @if ($search !== '')
                    <x-slot:action><x-button :href="route('admin.allUsers')" variant="quiet">Show everyone</x-button></x-slot:action>
                @endif
            </x-empty>
        @else
            <x-table label="Users" :columns="['Name', 'Role']" class="mt-8">
                @foreach ($users as $user)
                    <tr>
                        <td class="[overflow-wrap:anywhere]">{{ $user->name }}<span class="muted block">{{ $user->email }}</span></td>
                        <td>
                            <span class="block">{{ $user->role->name }}</span>
                            @if ($user->role !== App\Enums\UserRole::Admin)
                                @php
                                    $isCoach = $user->role === App\Enums\UserRole::Coach;
                                @endphp
                                <form method="POST" action="{{ route($isCoach ? 'admin.studentUser' : 'admin.coachUser', $user) }}">
                                    @csrf
                                    <button class="link whitespace-nowrap py-1" data-busy="Saving…">Make {{ $isCoach ? 'student' : 'coach' }}<span class="sr-only">: {{ $user->name }}</span></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
            {{ $users->links() }}
        @endif
    </section>
</x-app-layout>
