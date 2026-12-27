{{-- No menu and no database here, so this page also works when those are the problem. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite('resources/css/app.css')
</head>
<body>
    <main class="mx-auto max-w-xl sm:px-8 sm:py-16">
        <p class="px-5 py-5 font-serif text-xl font-semibold text-white sm:px-0">{{ config('app.name') }}</p>
        <section class="sheet sm:px-12">
            <h1>@yield('title')</h1>
            <p class="mt-5">@yield('message')</p>
            <x-button href="/dashboard" class="mt-8">Go to the start page</x-button>
        </section>
    </main>
</body>
</html>
