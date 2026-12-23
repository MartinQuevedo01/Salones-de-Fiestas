@if ($paginator->hasPages())
    <nav class="paginas" aria-label="Páginas">
        @if ($paginator->onFirstPage()) @else <a class="boton" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('pagination.previous') }}</a> @endif
        <span class="suave">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages()) <a class="boton" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('pagination.next') }}</a> @endif
    </nav>
@endif
