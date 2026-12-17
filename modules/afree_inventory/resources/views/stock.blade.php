@extends('layouts.app')

@section('title', 'Stock par produit | Afree-ERP')
@section('breadcrumb', 'Stock par produit')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks</span>
            <h1 id="inv-title">Stock par produit</h1>
            <p class="inv-description">Quantités en stock pour chaque produit et chaque entrepôt : quantité physique, quantité réservée et quantité disponible.</p>
        </div>
    </section>

    @include('afree_inventory::_nav')

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="inv-panel" aria-labelledby="inv-stock-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="inv-stock-title">Niveaux de stock</h2>
                <p>{{ $levels->count() }} ligne(s) affichée(s), 200 au maximum.</p>
            </div>
        </header>

        <form class="inv-filters" method="get" action="{{ route('inventory.web.stock') }}">
            <div class="inv-field">
                <label for="stock-warehouse">Entrepôt</label>
                <select id="stock-warehouse" name="warehouse_id">
                    <option value="">Tous les entrepôts</option>
                    @foreach ($warehouseIndex as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouseId === $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="inv-filters-actions">
                <button class="inv-button inv-button-primary" type="submit">Filtrer</button>
                @if ($warehouseId !== '')
                    <a class="inv-button inv-button-ghost" href="{{ route('inventory.web.stock') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if ($levels->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucun stock enregistré</strong>
                <p>Ajoutez une entrée de stock depuis l’onglet « Mouvements de stock » ou réceptionnez une commande fournisseur.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col" class="inv-align-right">En stock</th>
                            <th scope="col" class="inv-align-right">Réservé</th>
                            <th scope="col" class="inv-align-right">Disponible</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($levels as $level)
                            @php
                                $product = $productIndex->get($level->product_id);
                                $warehouse = $warehouseIndex->get($level->warehouse_id);
                            @endphp
                            <tr>
                                <td>
                                    @if ($product)
                                        <strong>{{ $product->name }}</strong>
                                        <small class="inv-id-note">{{ $product->sku }}</small>
                                    @else
                                        <span class="inv-id">{{ \Afree\Inventory\Infrastructure\Reservation::shortenId($level->product_id) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($warehouse)
                                        {{ $warehouse->name }}
                                        <small class="inv-id-note">{{ $warehouse->code }}</small>
                                    @else
                                        <span class="inv-id">{{ \Afree\Inventory\Infrastructure\Reservation::shortenId($level->warehouse_id) }}</span>
                                    @endif
                                </td>
                                <td class="inv-align-right inv-quantity">{{ $level->quantity_on_hand }}</td>
                                <td class="inv-align-right inv-quantity">{{ $level->quantity_reserved }}</td>
                                <td class="inv-align-right inv-quantity">{{ $level->quantity_available }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="page-footer">
        <a class="module-link" href="/">← Retour au tableau de bord</a>
    </p>
@endsection
