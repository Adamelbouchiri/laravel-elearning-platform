<x-app-layout :title="'Certificate for '.$course->name">
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 pb-5 max-sm:px-5 print:hidden">
        <a href="{{ route('user.profile') }}" class="link text-mist">Back to your profile</a>
        <x-button type="button" variant="brass" icon="print" onclick="window.print()">Print or save as PDF</x-button>
    </div>

    <article class="certificate" style="--spine: var(--spine-{{ $course->id % 6 }})">
        <div>
            <svg aria-hidden="true" viewBox="0 0 120 84" class="mb-6 w-24" stroke-linecap="round" stroke-linejoin="round">
                <path d="M39 34 63 45 82 84H4z" fill="#ffe08c" fill-opacity=".55"/>
                <path d="M88 80 100 48 66 16" fill="none" stroke="#b8871f" stroke-width="5"/>
                <circle cx="51" cy="35" r="8" fill="#fff3c4"/>
                <path d="m52 8 17 8 4 29-42-20zM72 82a18 8 0 0 1 36 0z" fill="#efc152" stroke="#efc152" stroke-width="3"/>
            </svg>
            <p>This certificate goes to</p>
            <h1 class="mt-2">{{ auth()->user()->name }}</h1>
            <p class="mt-6 max-w-xl text-lg">for completing the course <strong>{{ $course->name }}</strong> in the class <strong>{{ $course->classe->name }}</strong>, taught by {{ $course->classe->coach->name }}.</p>
        </div>
        <div class="mt-12 flex flex-wrap justify-between gap-x-10 gap-y-1 border-t border-soft pt-4">
            @if ($completedAt)
                <p>Completed on {{ Illuminate\Support\Carbon::parse($completedAt)->format('j F Y') }}</p>
            @endif
            <p class="font-serif font-semibold">{{ config('app.name') }}</p>
        </div>
    </article>
</x-app-layout>
