@if ($paginator->hasPages())
    <nav aria-label="Pages" class="mt-8 flex flex-wrap items-center gap-4">
        @unless ($paginator->onFirstPage())
            <x-button :href="$paginator->previousPageUrl()" variant="quiet" rel="prev">Previous</x-button>
        @endunless
        <p class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</p>
        @if ($paginator->hasMorePages())
            <x-button :href="$paginator->nextPageUrl()" variant="quiet" rel="next">Next</x-button>
        @endif
    </nav>
@endif
