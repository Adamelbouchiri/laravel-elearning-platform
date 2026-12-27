{{--
  One class or course as a book. The number keeps the same colour for the same
  class everywhere, and the name lets the book grow into the cover of its page.
--}}
@props(['number', 'title', 'href' => null, 'level' => 'h3', 'kind' => 'class'])
<li {{ $attributes->class('book') }} style="--spine: var(--spine-{{ $number % 6 }}); @if ($href) view-transition-name: {{ $kind }}-{{ $number }} @endif">
    <{{ $level }} class="text-xl">
        @if ($href)
            <a href="{{ $href }}">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </{{ $level }}>
    {{ $slot }}
</li>
