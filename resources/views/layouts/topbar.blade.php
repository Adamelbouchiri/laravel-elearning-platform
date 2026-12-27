{{-- For guests, and for everyone on the start page. --}}
<header class="mx-auto w-full max-w-6xl px-5 sm:px-8">
    <nav aria-label="Main" class="flex flex-wrap items-center gap-x-6 gap-y-1 py-4">
        <a href="{{ route('home') }}" class="mr-auto flex items-center gap-2.5 py-2 font-serif text-xl font-semibold text-white"><x-icon name="lamp" class="size-6 text-brass" />{{ config('app.name') }}</a>
        @auth
            @if (auth()->user()->isApproved)
                <a href="{{ route('dashboard') }}" class="py-2.5 font-semibold text-white hover:underline">My page</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="py-2.5 hover:text-white" data-busy="Logging out…">Log out</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="py-2.5 hover:text-white">Log in</a>
            <a href="{{ route('register') }}" class="py-2.5 hover:text-white">Register</a>
        @endauth
    </nav>
</header>
