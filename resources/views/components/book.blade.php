{{-- One class or course as a book. The number keeps the same colour for the same class everywhere. --}}
@props(['number', 'title', 'href' => null, 'level' => 'h3'])
@php
    $spines = ['#f29c84', '#95c8df', '#abd188', '#c9b8e8', '#ecd6a4', '#efafbb'];
@endphp
<li {{ $attributes->class('book') }} style="--spine: {{ $spines[$number % count($spines)] }}">
    <{{ $level }} class="text-xl">
        @if ($href)
            <a href="{{ $href }}">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </{{ $level }}>
    {{ $slot }}
</li>
