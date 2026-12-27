@props(['href'])
<p class="px-5 pb-4 sm:px-0">
    <a href="{{ $href }}" class="inline-flex items-center gap-2 py-1 text-mist hover:text-white">
        <svg aria-hidden="true" viewBox="0 0 16 16" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 8H3m4-4L3 8l4 4"/></svg>
        {{ $slot }}
    </a>
</p>
