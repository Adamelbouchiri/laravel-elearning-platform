{{-- The browser's own dialog: it keeps the focus inside and closes with Escape. --}}
@props(['id'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('m-auto w-[min(32rem,calc(100vw-2rem))] rounded-2xl border-t-[10px] border-brass p-6 sm:p-9') }}>
    <h2 id="{{ $id }}-title">{{ $title }}</h2>
    {{ $slot }}
</dialog>
