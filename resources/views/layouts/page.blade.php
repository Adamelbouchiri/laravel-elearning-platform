<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>
        {{-- Before the first paint, so the room does not change its colour. --}}
        const hour = new Date().getHours();
        document.documentElement.dataset.light = hour < 5 ? 'night' : hour < 11 ? 'morning' : hour < 17 ? 'day' : hour < 21 ? 'evening' : 'night';
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-10 focus:bg-brass focus:px-4 focus:py-2 focus:text-ink">Skip to the content</a>

    <header x-data="{ open: false }" x-on:keydown.escape="open = false" class="mx-auto w-full max-w-6xl px-5 sm:px-8">
        <nav aria-label="Main" class="flex flex-wrap items-center gap-x-7 gap-y-1 py-4">
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="mr-auto py-2 font-serif text-xl font-semibold text-white">{{ config('app.name') }}</a>

            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="menu"
                class="py-2 font-semibold text-white lg:hidden" x-text="open ? 'Close menu' : 'Menu'">Menu</button>

            <ul id="menu" x-bind:class="{ 'max-lg:hidden': ! open }"
                class="max-lg:hidden w-full border-t border-seam py-3 lg:flex lg:w-auto lg:items-center lg:gap-7 lg:border-0 lg:py-0">
                @foreach ($links() as $label => [$name, $active])
                    <li>
                        <a href="{{ route($name) }}" @if (request()->routeIs(explode('|', $active))) aria-current="page" @endif
                            class="block py-2.5 hover:text-white aria-[current=page]:font-semibold aria-[current=page]:text-brass">{{ $label }}</a>
                    </li>
                @endforeach
                @auth
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="block py-2.5 hover:text-white" data-busy="Logging out…">Log out</button>
                        </form>
                    </li>
                @else
                    <li><a href="{{ route('login') }}" class="block py-2.5 hover:text-white">Log in</a></li>
                    <li><a href="{{ route('register') }}" class="block py-2.5 hover:text-white">Register</a></li>
                @endauth
            </ul>
        </nav>
    </header>

    <main id="main" tabindex="-1" @class(['mx-auto w-full flex-1 outline-none sm:px-8 sm:pb-16', 'max-w-6xl' => ! $narrow, 'max-w-xl' => $narrow])>
        @foreach ($messages() as [$type, $text])
            <x-alert :type="$type">{{ $text }}</x-alert>
        @endforeach

        {{ $slot }}
    </main>
</body>
</html>
