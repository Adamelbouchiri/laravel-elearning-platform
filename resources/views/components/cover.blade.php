{{-- The top of a class or course page: its book, opened. Put it first in a sheet. --}}
@props(['number', 'title', 'kind' => 'class'])
<header {{ $attributes->class('cover') }} style="--spine: var(--spine-{{ $number % 6 }}); view-transition-name: {{ $kind }}-{{ $number }}">
    <h1>{{ $title }}</h1>
    {{ $slot }}
</header>
