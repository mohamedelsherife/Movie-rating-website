{{-- Previous / next links. <x-pagination :pages="$titles" /> · hidden when everything fits on one page --}}
@props(['pages'])

@if ($pages->hasPages())
    <nav {{ $attributes->class('pagination') }} aria-label="Pages">
        @if ($pages->previousPageUrl())
            <x-button :href="$pages->previousPageUrl()" variant="ghost" size="sm" icon="arrow-left" rel="prev">Previous</x-button>
        @endif
        <span class="pagination-info">Page {{ $pages->currentPage() }} of {{ $pages->lastPage() }}</span>
        @if ($pages->nextPageUrl())
            <x-button :href="$pages->nextPageUrl()" variant="ghost" size="sm" icon="arrow-right" rel="next">Next</x-button>
        @endif
    </nav>
@endif
