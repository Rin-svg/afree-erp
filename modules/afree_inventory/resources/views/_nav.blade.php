<nav class="inv-tabs" aria-label="Navigation des stocks">
    <a class="inv-tab{{ request()->routeIs('inventory.web.reservations') ? ' is-active' : '' }}" href="{{ route('inventory.web.reservations') }}" @if (request()->routeIs('inventory.web.reservations')) aria-current="page" @endif>Réservations</a>
    <a class="inv-tab{{ request()->routeIs('inventory.web.stock') ? ' is-active' : '' }}" href="{{ route('inventory.web.stock') }}" @if (request()->routeIs('inventory.web.stock')) aria-current="page" @endif>Stock par produit</a>
    <a class="inv-tab{{ request()->routeIs('inventory.web.movements') ? ' is-active' : '' }}" href="{{ route('inventory.web.movements') }}" @if (request()->routeIs('inventory.web.movements')) aria-current="page" @endif>Mouvements de stock</a>
    <a class="inv-tab{{ request()->routeIs('inventory.web.warehouses') ? ' is-active' : '' }}" href="{{ route('inventory.web.warehouses') }}" @if (request()->routeIs('inventory.web.warehouses')) aria-current="page" @endif>Entrepôts</a>
</nav>
