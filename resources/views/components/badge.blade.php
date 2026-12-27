@props(['tone' => 'plain'])
<span {{ $attributes->class([
    'inline-block whitespace-nowrap rounded px-2 py-0.5 text-[0.9375rem] font-semibold',
    'bg-room text-white' => $tone === 'done',
    'bg-blush text-[#6e1715]' => $tone === 'wrong',
    'border border-(--muted) text-(--heading)' => $tone === 'plain',
]) }}>{{ $slot }}</span>
