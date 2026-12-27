@props(['href' => null, 'variant' => 'primary'])
@php
    $classes = 'button inline-flex min-h-11 items-center justify-center rounded-full px-6 py-2.5 text-center font-semibold transition-[background-color,border-color] disabled:opacity-70 '.match ($variant) {
        'primary' => 'bg-room text-white hover:bg-shelf',
        'brass' => 'bg-brass text-ink hover:bg-[#f6d27c]',
        'quiet' => 'border border-(--muted) text-(--heading) hover:border-(--heading)',
        'danger' => 'bg-danger text-white hover:bg-[#7d1816]',
    };
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
