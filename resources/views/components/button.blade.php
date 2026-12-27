{{-- A key that goes down when it is pressed. Its look is in buttons.css. --}}
@props(['href' => null, 'variant' => 'primary', 'icon' => null])
@php
    $classes = "button button-{$variant}";
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</button>
@endif
