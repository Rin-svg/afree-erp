@extends('layouts.app')

@section('title', 'Mouvements de stock | Afree-ERP')
@section('breadcrumb', 'Mouvements de stock')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
@endsection

@php
    $typeLabels = [
        'in' => 'Entrée',
        'out' => 'Sortie',
        'adjustment' => 'Ajustement',
        'transfer_in' => 'Transfert entrant',
        'transfer_out' => 'Transfert sortant',
    ];
@endphp

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks</span>
            <h1 id="inv-title">Mouvements de stock</h1>
            <p class="inv-description">Historique des entrées et sorties de stock. Enregistrez ici une entrée, une sortie ou un ajustement manuel.</p>
        </div>
    </section>

    @include('afree_inventory::_nav')

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->has('movement'))
        <p class="inv-flash inv-flash-error" role="alert">{{ $errors->first('movement') }}</p>
    @endif

    @can('inventory.movement.create')
        <section class="inv-panel" aria-labelledby="inv-movement-new-title">
            <header class="inv-panel-heading">
                <div>
                    <h2 id="inv-movement-new-title">Enregistrer un mouvement</h2>
                    <p>Choisissez le produit, l’entrepôt, le type et la quantité.</p>
                </div>
            </header>
            <form class="inv-filters" method="post" action="{{ route('inventory.web.movements.store') }}">
                @csrf
                <div class="inv-field">
                    <label for="movement-product">Produit</label>
                    <select id="movement-product" name="product_id" required>
                        <option value="">— Choisir un produit —</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id') === $product->id)>{{ $product->sku }} — {{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="inv-field">
                    <label for="movement-warehouse">Entrepôt</label>
                    <select id="movement-warehouse" name="warehouse_id" required>
                        <option value="">— Choisir un entrepôt —</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="inv-field">
                    <label for="movement-type">Type</label>
                    <select id="movement-type" name="type" required>
                        @foreach ($typeLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', 'in') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="inv-field">
                    <label for="movement-quantity">Quantité</label>
                    <input id="movement-quantity" name="quantity" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}">
                </div>
                <div class="inv-filters-actions">
                    <button class="inv-button inv-button-primary" type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="inv-panel" aria-labelledby="inv-movements-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="inv-movements-title">Derniers mouvements</h2>
                <p>{{ $movements->count() }} mouvement(s) affiché(s), 100 au maximum.</p>
            </div>
        </header>

        @if ($movements->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">⇅</span>
                <strong>Aucun mouvement de stock</strong>
                <p>Les entrées, sorties et réceptions apparaîtront ici.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col">Type</th>
                            <th scope="col" class="inv-align-right">Variation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movements as $movement)
                            @php
                                $product = $productIndex->get($movement->product_id);
                                $warehouse = $warehouseIndex->get($movement->warehouse_id);
                            @endphp
                            <tr>
                                <td class="inv-date">{{ $movement->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>
                                    @if ($product)
                                        {{ $product->name }}
                                        <small class="inv-id-note">{{ $product->sku }}</small>
                                    @else
                                        <span class="inv-id">{{ \Afree\Inventory\Infrastructure\Reservation::shortenId($movement->product_id) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($warehouse)
                                        {{ $warehouse->name }}
                                    @else
                                        <span class="inv-id">{{ \Afree\Inventory\Infrastructure\Reservation::shortenId($movement->warehouse_id) }}</span>
                                    @endif
                                </td>
                                <td>{{ $typeLabels[$movement->type] ?? $movement->type }}</td>
                                <td class="inv-align-right inv-quantity">{{ $movement->quantity_delta }}</td>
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
