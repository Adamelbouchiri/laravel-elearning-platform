@props(['lesson'])
@php
    $url = route('lesson.file', $lesson);
@endphp
<div {{ $attributes }} x-data="{ failed: false }">
    @switch($lesson->kind())
        @case('video')
            <video controls preload="metadata" src="{{ $url }}" x-on:error="failed = true" x-show="! failed" aria-label="Video: {{ $lesson->name }}" class="aspect-video w-full rounded-md bg-black"></video>
            @break
        @case('image')
            <img src="{{ $url }}" alt="{{ $lesson->description }}" x-on:error="failed = true" x-show="! failed" class="max-h-[75vh] max-w-full rounded-md">
            @break
        @case('pdf')
            {{-- Phones often cannot show a PDF inside a page, so there is always a link. --}}
            <iframe src="{{ $url }}#navpanes=0&view=FitH" title="{{ $lesson->name }} (PDF)" class="hidden h-[70vh] w-full rounded-md border border-crease bg-white sm:block"></iframe>
            <p class="sm:mt-3"><a href="{{ $url }}" target="_blank" class="link">Open the PDF in a new tab</a></p>
            @break
        @default
            <p>Browsers cannot play this type of file. <a href="{{ $url }}" download class="link">Download it</a> to watch it.</p>
    @endswitch
    <p x-cloak x-show="failed" role="alert">The file did not load. Reload the page, and tell your coach if it happens again.</p>
</div>
