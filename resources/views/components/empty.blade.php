@props(['title'])
<div {{ $attributes->class('max-w-md py-6') }}>
    <p class="font-serif text-xl text-(--heading)">{{ $title }}</p>
    <div class="muted mt-2">{{ $slot }}</div>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
