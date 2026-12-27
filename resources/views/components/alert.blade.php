@props(['type' => 'success'])
<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->class([
    'mx-5 mb-5 rounded-md border-l-4 px-4 py-3 sm:mx-0',
    'border-brass bg-lit text-ink' => $type === 'success',
    'border-danger bg-blush text-[#6e1715]' => $type === 'error',
]) }}>{{ $slot }}</div>
