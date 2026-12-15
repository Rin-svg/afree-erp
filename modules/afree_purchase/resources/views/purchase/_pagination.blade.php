@if ($paginator->hasPages())
    <nav class="purchase-pagination" aria-label="{{ $label }}">
        @if ($paginator->onFirstPage())
            <span class="button purchase-disabled" aria-disabled="true">{{ __('purchase::ui.common.previous') }}</span>
        @else
            <a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('purchase::ui.common.previous') }}</a>
        @endif

        <span class="purchase-page-info">{{ __('purchase::ui.common.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('purchase::ui.common.next') }}</a>
        @else
            <span class="button purchase-disabled" aria-disabled="true">{{ __('purchase::ui.common.next') }}</span>
        @endif
    </nav>
@endif
