@if ($paginator->hasPages())
    <nav class="actions">
        @if ($paginator->onFirstPage())
            <span class="btn btn-sm muted">‹ Předchozí</span>
        @else
            <a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Předchozí</a>
        @endif
        <span class="muted">strana {{ $paginator->currentPage() }} z {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Další ›</a>
        @else
            <span class="btn btn-sm muted">Další ›</span>
        @endif
    </nav>
@endif
