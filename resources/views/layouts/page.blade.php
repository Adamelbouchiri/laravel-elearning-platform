<!DOCTYPE html>
<html lang="en" @if ($focus) data-focus="on" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>
        {{-- Before the first paint, so the room does not change its colour. --}}
        const hour = new Date().getHours();
        const room = document.documentElement.dataset;
        room.light = hour < 5 ? 'night' : hour < 11 ? 'morning' : hour < 17 ? 'day' : hour < 21 ? 'evening' : 'night';
        try {
            if (room.focus && localStorage.getItem('focus-light') === 'off') room.focus = 'off';
        } catch {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body @class(['min-h-screen', 'flex flex-col' => ! $sidebar(), 'lg:grid lg:grid-cols-[16.5rem_minmax(0,1fr)]' => $sidebar()])>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-10 focus:bg-brass focus:px-4 focus:py-2 focus:text-ink">Skip to the content</a>

    @includeWhen($sidebar(), 'layouts.sidebar')
    @includeUnless($sidebar(), 'layouts.topbar')

    <div @class(['flex min-w-0 flex-1 flex-col', 'pt-6 lg:pt-8' => $sidebar()])>
        <main id="main" tabindex="-1" @class(['@container mx-auto w-full flex-1 outline-none sm:px-8 sm:pb-16', 'max-w-6xl' => ! $narrow, 'max-w-xl' => $narrow])>
            @foreach ($messages() as [$type, $text])
                <x-alert :type="$type">{{ $text }}</x-alert>
            @endforeach

            {{ $slot }}
        </main>
    </div>
</body>
</html>
