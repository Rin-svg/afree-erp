@if ($paginator->hasPages())
    <nav class="partners-pagination" aria-label="{{ __('partners::ui.index.pagination') }}">
        @if ($paginator->onFirstPage())
            <span class="button partners-disabled" aria-disabled="true">{{ __('partners::ui.common.previous') }}</span>
        @else
            <a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('partners::ui.common.previous') }}</a>
        @endif

        <span class="partners-page-info">{{ __('partners::ui.common.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('partners::ui.common.next') }}</a>
        @else
            <span class="button partners-disabled" aria-disabled="true">{{ __('partners::ui.common.next') }}</span>
        @endif
    </nav>
@endif
