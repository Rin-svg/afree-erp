@if ($paginator->hasPages())
    <nav class="catalog-pagination" aria-label="{{ __('catalog::ui.pagination.label') }}">
        <span>{{ __('catalog::ui.pagination.info', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage(), 'total' => $paginator->total()]) }}</span>
        <span class="catalog-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="button is-disabled" aria-disabled="true">{{ __('catalog::ui.pagination.previous') }}</span>
            @else
                <a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('catalog::ui.pagination.previous') }}</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('catalog::ui.pagination.next') }}</a>
            @else
                <span class="button is-disabled" aria-disabled="true">{{ __('catalog::ui.pagination.next') }}</span>
            @endif
        </span>
    </nav>
@endif
