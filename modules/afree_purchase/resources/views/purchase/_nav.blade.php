<nav class="purchase-tabs" aria-label="{{ __('purchase::ui.nav.label') }}">
    @if ($abilities['orders_read'])
        <a class="purchase-tab" href="{{ route('purchase.index') }}" @if ($current === 'orders') aria-current="page" @endif>{{ __('purchase::ui.nav.orders') }}</a>
    @endif
</nav>
