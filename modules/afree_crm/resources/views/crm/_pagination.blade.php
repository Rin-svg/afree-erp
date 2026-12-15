@if ($paginator->hasPages())
    <nav class="crm-pagination" aria-label="{{ $label }}">
        @if ($paginator->onFirstPage())
            <span class="button crm-disabled" aria-disabled="true">{{ __('crm::ui.common.previous') }}</span>
        @else
            <a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('crm::ui.common.previous') }}</a>
        @endif

        <span class="crm-page-info">{{ __('crm::ui.common.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('crm::ui.common.next') }}</a>
        @else
            <span class="button crm-disabled" aria-disabled="true">{{ __('crm::ui.common.next') }}</span>
        @endif
    </nav>
@endif
