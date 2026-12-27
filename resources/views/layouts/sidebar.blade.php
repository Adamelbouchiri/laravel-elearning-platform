{{-- The menu of every role. On a small screen it opens below the name of the site. --}}
<header x-data="{ open: false }" x-on:keydown.escape="open = false" @class(['sidebar', 'dims' => $focus])>
    <div class="flex items-center justify-between gap-4 px-5 py-3 lg:px-6 lg:pt-7 lg:pb-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 py-2 font-serif text-xl font-semibold text-white"><x-icon name="lamp" class="size-6 text-brass" />{{ config('app.name') }}</a>
        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="menu"
            class="min-h-11 font-semibold text-white lg:hidden" x-text="open ? 'Close menu' : 'Menu'">Menu</button>
    </div>

    <div id="menu" x-bind:class="{ 'max-lg:hidden': ! open }" class="max-lg:hidden flex flex-1 flex-col pb-4">
        <nav aria-label="Main">
            <ul>
                @foreach ($links() as $label => [$name, $active, $icon])
                    @php
                        $isActive = request()->routeIs(explode('|', $active));
                    @endphp
                    <li>
                        <a href="{{ route($name) }}" class="side-link" @if ($isActive) aria-current="page" @endif>
                            <x-icon :name="$icon" />{{ $label }}
                            @if ($name === 'admin.users' && $waiting() > 0)
                                <span class="ml-auto rounded-full bg-brass px-2 text-base font-semibold text-ink">{{ $waiting() }}<span class="sr-only"> waiting</span></span>
                            @endif
                            @if ($isActive)
                                <span class="ribbon" aria-hidden="true"></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="mt-6 border-t border-seam pt-4 lg:mt-auto">
            <p class="px-5 pb-2 [overflow-wrap:anywhere] lg:px-6"><span class="font-semibold text-white">{{ auth()->user()->name }}</span><br>{{ auth()->user()->role->name }}</p>
            <a href="{{ route('home') }}" class="side-link"><x-icon name="home" />Start page</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="side-link" data-busy="Logging out…"><x-icon name="logout" />Log out</button>
            </form>
        </div>
    </div>
</header>
