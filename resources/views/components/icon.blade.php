@props(['name'])
@php
    $paths = [
        'overview' => 'M3 3h6v7H3zM11.5 3H17v4h-5.5zM11.5 9.5H17V17h-5.5zM3 12.5h6V17H3z',
        'approvals' => 'M8 9.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2.5 17c0-3 2.4-5 5.5-5 1.2 0 2.3.3 3.2.8M12.5 15.5l1.8 1.8 3.2-3.8',
        'users' => 'M7.5 9.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 17c0-3 2.4-5 5.5-5s5.5 2 5.5 5M13 3.9a3 3 0 0 1 0 5.2M15 12.4c1.8.7 3 2.4 3 4.6',
        'master' => 'M3 3.5h14v9H3zM10 12.5V17M6.5 17h7M8.7 6v4l3.2-2z',
        'classes' => 'M3 4h4v13H3zM7 4h4v13H7zM11.3 5.3l3.7-1 3 11.6-3.7 1z',
        'new' => 'M10 4v12M4 10h12',
        'today' => 'M10 5.5C8 4 5.5 3.7 2.5 4v11.5c3-.3 5.5 0 7.5 1.5 2-1.5 4.5-1.8 7.5-1.5V4c-3-.3-5.5 0-7.5 1.5zM10 5.5V17',
        'calendar' => 'M3 5h14v12H3zM3 9h14M7 3v4M13 3v4',
        'profile' => 'M10 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zM7 11.2 6 17.5l4-2 4 2-1-6.3',
        'settings' => 'M3 6h7M14 6h3M3 14h3M10 14h7M12 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM8 16a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
        'home' => 'M3 9.5 10 3.5l7 6V17h-5v-4.5H8V17H3z',
        'logout' => 'M8 3.5H3.5v13H8M8.5 10H17M13.5 6.5 17 10l-3.5 3.5',
        'print' => 'M6 7V3h8v4M6 14H3V7h14v7h-3M6 12h8v5H6z',
        'lamp' => 'M8 17.5h8M12 17.5l3-6.5-5-5.5M7.5 4.2l4 1.7.8 5.6-8.8-3.6z',
    ];
@endphp
<svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->class('size-5 shrink-0') }}><path d="{{ $paths[$name] }}"/></svg>
