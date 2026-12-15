<nav class="billing-tabs" aria-label="{{ __('billing::ui.nav.label') }}">
    @if ($abilities['orders_read'])
        <a class="billing-tab" href="{{ route('billing.index') }}" @if ($current === 'orders') aria-current="page" @endif>{{ __('billing::ui.nav.orders') }}</a>
    @endif
</nav>
