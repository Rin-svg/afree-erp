@if ($paginator->hasPages())
    <nav class="sales-pagination" aria-label="{{ $label }}">
        @if ($paginator->onFirstPage())
            <span class="button sales-disabled" aria-disabled="true">{{ __('sales::ui.common.previous') }}</span>
        @else
            <a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('sales::ui.common.previous') }}</a>
        @endif

        <span class="sales-page-info">{{ __('sales::ui.common.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('sales::ui.common.next') }}</a>
        @else
            <span class="button sales-disabled" aria-disabled="true">{{ __('sales::ui.common.next') }}</span>
        @endif
    </nav>
@endif
