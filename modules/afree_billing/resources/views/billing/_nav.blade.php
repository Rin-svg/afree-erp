<nav class="billing-tabs" aria-label="{{ __('billing::ui.nav.label') }}">
    @if ($abilities['orders_read'])
        <a class="billing-tab" href="{{ route('billing.index') }}" @if ($current === 'orders') aria-current="page" @endif>{{ __('billing::ui.nav.orders') }}</a>
    @endif
    @if ($abilities['invoices_read'])
        <a class="billing-tab" href="{{ route('billing.invoices.index') }}" @if ($current === 'invoices') aria-current="page" @endif>{{ __('billing::ui.nav.invoices') }}</a>
    @endif
</nav>
