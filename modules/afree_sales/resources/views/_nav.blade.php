<nav class="sales-tabs" aria-label="{{ __('sales::ui.nav.label') }}">
    <a class="sales-tab{{ request()->routeIs('sales.web.index') ? ' is-active' : '' }}" href="{{ route('sales.web.index') }}" @if (request()->routeIs('sales.web.index')) aria-current="page" @endif>{{ __('sales::ui.nav.overview') }}</a>
    @if ($abilities['quotes_read'])
        <a class="sales-tab{{ request()->routeIs('sales.quotes.*') ? ' is-active' : '' }}" href="{{ route('sales.quotes.index') }}" @if (request()->routeIs('sales.quotes.*')) aria-current="page" @endif>{{ __('sales::ui.nav.quotes') }}</a>
    @endif
    @if ($abilities['orders_read'])
        <a class="sales-tab{{ request()->routeIs('sales.orders.*', 'sales.deliveries.*') ? ' is-active' : '' }}" href="{{ route('sales.orders.index') }}" @if (request()->routeIs('sales.orders.*', 'sales.deliveries.*')) aria-current="page" @endif>{{ __('sales::ui.nav.orders') }}</a>
    @endif
</nav>
