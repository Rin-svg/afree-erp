@if ($paginator->hasPages())
    <nav class="billing-pagination" aria-label="{{ $label }}">
        @if ($paginator->onFirstPage())
            <span class="button billing-disabled" aria-disabled="true">{{ __('billing::ui.common.previous') }}</span>
        @else
            <a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('billing::ui.common.previous') }}</a>
        @endif

        <span class="billing-page-info">{{ __('billing::ui.common.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('billing::ui.common.next') }}</a>
        @else
            <span class="button billing-disabled" aria-disabled="true">{{ __('billing::ui.common.next') }}</span>
        @endif
    </nav>
@endif
