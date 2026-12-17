@extends('layouts.app')

@section('title', 'Nouvel inventaire | Afree-ERP')
@section('breadcrumb', 'Nouvel inventaire')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-stocktakes.css') }}">
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">Nouvel inventaire</h1>
            <p class="inv-description">
                Saisissez ce que vous avez compté. Laissez vide un produit que vous n'avez pas compté :
                il ne fera pas partie de l'inventaire.
            </p>
        </div>
    </section>

    @if ($errors->any())
        <div class="inv-flash inv-flash-error" role="alert">
            <strong>L'inventaire n'a pas été enregistré :</strong>
            <ul class="wh-error-list">
                @foreach (collect($errors->all())->unique() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($warehouse === null)
        <section class="inv-panel">
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucun entrepôt</strong>
                <p>Créez d'abord un entrepôt dans <a class="module-link" href="{{ url('/inventory/warehouses') }}">Entrepôts</a>.</p>
            </div>
        </section>
    @else
        <section class="inv-panel" aria-labelledby="st-pick-title">
            <form class="inv-filters st-filters" method="get" action="{{ url('/inventory/stocktakes/create') }}">
                <div class="inv-field">
                    <label for="st-warehouse-pick" id="st-pick-title">Entrepôt à compter</label>
                    <select id="st-warehouse-pick" name="warehouse">
                        @foreach ($warehouses as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $warehouse->id)>
                                {{ $option->code }} · {{ $option->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="inv-filters-actions">
                    <button class="inv-button inv-button-primary" type="submit">Afficher ses produits</button>
                </div>
            </form>
        </section>

        <section class="inv-panel st-panel-gap" aria-labelledby="st-sheet-title">
            <form method="post" action="{{ url('/inventory/stocktakes') }}" novalidate>
                @csrf
                <input type="hidden" name="warehouse_id" value="{{ $warehouse->id }}">

                <header class="inv-panel-heading">
                    <div>
                        <h2 id="st-sheet-title">Feuille de comptage — {{ $warehouse->code }} · {{ $warehouse->name }}</h2>
                        <p>{{ $products->count() }} produit(s) enregistré(s) dans cet entrepôt.</p>
                    </div>
                </header>

                <div class="wh-form st-reason">
                    <div class="inv-field">
                        <label for="st-reason">Motif</label>
                        <input
                            id="st-reason"
                            name="reason"
                            type="text"
                            maxlength="255"
                            value="{{ old('reason', 'Inventaire du '.now()->format('d/m/Y')) }}"
                        >
                    </div>
                </div>

                <div class="inv-table-wrapper">
                    <table class="inv-table st-sheet">
                        <caption class="inv-visually-hidden">Produits à compter</caption>
                        <thead>
                            <tr>
                                <th scope="col">Produit</th>
                                <th scope="col" class="inv-align-right">Stock théorique</th>
                                <th scope="col" class="st-col-count">Quantité comptée</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $index => $product)
                                <tr>
                                    <td>
                                        <span class="inv-id" title="{{ $product['product_id'] }}">{{ substr($product['product_id'], 0, 8) }}</span>
                                        <input type="hidden" name="lines[{{ $index }}][product_id]" value="{{ $product['product_id'] }}">
                                    </td>
                                    <td class="inv-align-right inv-quantity">{{ $product['expected'] }}</td>
                                    <td class="st-col-count">
                                        <input
                                            class="st-count-input"
                                            name="lines[{{ $index }}][counted_quantity]"
                                            type="text"
                                            inputmode="decimal"
                                            aria-label="Quantité comptée pour {{ substr($product['product_id'], 0, 8) }}"
                                            value="{{ old('lines.'.$index.'.counted_quantity') }}"
                                            placeholder="Non compté"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="st-extra-row">
                                <td>
                                    <input type="hidden" name="lines[extra][extra]" value="1">
                                    <input
                                        class="st-count-input st-extra-product"
                                        name="lines[extra][product_id]"
                                        type="text"
                                        aria-label="Identifiant d'un produit trouvé en plus"
                                        value="{{ old('lines.extra.product_id') }}"
                                        placeholder="Produit trouvé en plus (identifiant)"
                                    >
                                </td>
                                <td class="inv-align-right inv-quantity">0.000</td>
                                <td class="st-col-count">
                                    <input
                                        class="st-count-input"
                                        name="lines[extra][counted_quantity]"
                                        type="text"
                                        inputmode="decimal"
                                        aria-label="Quantité comptée du produit trouvé en plus"
                                        value="{{ old('lines.extra.counted_quantity') }}"
                                        placeholder="Non compté"
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="wh-form-actions st-actions">
                    <a class="inv-button inv-button-ghost" href="{{ url('/inventory/stocktakes') }}">Annuler</a>
                    <button class="inv-button inv-button-primary" type="submit">Enregistrer le brouillon</button>
                </div>
            </form>
        </section>
    @endif
@endsection
