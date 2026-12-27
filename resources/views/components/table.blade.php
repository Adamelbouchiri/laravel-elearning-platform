{{-- Scrolls sideways on a phone, also with the keyboard. --}}
@props(['label', 'columns'])
<div role="region" aria-label="{{ $label }}" tabindex="0" {{ $attributes->class('relative overflow-x-auto') }}>
    <table class="w-full text-left">
        <thead>
            <tr class="muted">
                @foreach ($columns as $column)
                    <th scope="col" class="whitespace-nowrap py-2 pr-4 sm:pr-6 font-semibold last:pr-0">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="[&_tr]:hover:bg-[color-mix(in_oklab,var(--heading)_6%,transparent)] [&_td]:border-t [&_td]:border-(--line) [&_td]:py-3.5 [&_td]:pr-4 sm:[&_td]:pr-6 [&_td:last-child]:pr-0">{{ $slot }}</tbody>
    </table>
</div>
