@extends('layouts.app')

@section('title', 'Stock prévisionnel | Afree-ERP')
@section('breadcrumb', 'Stock prévisionnel')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-alerts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-forecast.css') }}">
    <script defer src="{{ asset('js/inventory-stocktakes.js') }}"></script>
    <script defer src="{{ asset('js/alpine-csp.min.js') }}"></script>
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">Stock prévisionnel</h1>
            <p class="inv-description">
                Ce que vous aurez une fois reçues les marchandises attendues :
                <strong>prévisionnel = en stock − réservé pour les clients + à recevoir</strong>,
                comparé au stock minimum de chaque produit.
            </p>
        </div>
        <dl class="inv-counters" aria-label="Situation prévisionnelle">
            <div class="inv-counter al-counter-alert">
                <dt>Ruptures prévues</dt>
                <dd>{{ $counts['rupture'] }}</dd>
            </div>
            <div class="inv-counter fc-counter-below">
                <dt>Sous le seuil</dt>
                <dd>{{ $counts['below'] }}</dd>
            </div>
            <div class="inv-counter is-released">
                <dt>Réceptions attendues</dt>
                <dd>{{ $counts['pending'] }}</dd>
            </div>
        </dl>
    </section>

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <div class="inv-flash inv-flash-error" role="alert">
            <strong>La réception attendue n'a pas été enregistrée :</strong>
            <ul class="wh-error-list">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="inv-panel" aria-labelledby="fc-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="fc-title">Prévision par produit</h2>
                <p>{{ $forecast->count() }} produit(s). Les ruptures prévues d'abord, puis les produits sous leur seuil.</p>
            </div>
        </header>

        <form class="inv-filters al-filters" method="get" action="{{ url('/inventory/forecast') }}">
            <div class="inv-field">
                <label for="fc-filter-warehouse">Entrepôt</label>
                <select id="fc-filter-warehouse" name="warehouse">
                    <option value="">Tous les entrepôts</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouseFilter === $warehouse->id)>
                            {{ $warehouse->code }} · {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="inv-filters-actions">
                <button class="inv-button inv-button-primary" type="submit">Filtrer</button>
                @if ($warehouseFilter !== '')
                    <a class="inv-button inv-button-ghost" href="{{ url('/inventory/forecast') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if ($forecast->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucun produit à prévoir</strong>
                <p>Un produit apparaît ici dès qu'il a du stock, un seuil ou une réception attendue.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Stock prévisionnel par produit et entrepôt</caption>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col" class="inv-align-right">En stock</th>
                            <th scope="col" class="inv-align-right">Réservé</th>
                            <th scope="col" class="inv-align-right">Disponible</th>
                            <th scope="col" class="inv-align-right">À recevoir</th>
                            <th scope="col" class="inv-align-right">Prévisionnel</th>
                            <th scope="col" class="inv-align-right">Minimum</th>
                            <th scope="col">État</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($forecast as $line)
                            <tr class="fc-row-{{ $line['state'] }}">
                                <td><span class="inv-id" title="{{ $line['product_id'] }}">{{ substr($line['product_id'], 0, 8) }}</span></td>
                                <td>{{ $line['warehouse'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $line['on_hand'] }}</td>
                                <td class="inv-align-right inv-quantity fc-muted">{{ $line['reserved'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $line['available'] }}</td>
                                <td class="inv-align-right inv-quantity fc-incoming">{{ $line['incoming'] }}</td>
                                <td class="inv-align-right inv-quantity fc-projected">{{ $line['projected'] }}</td>
                                <td class="inv-align-right inv-quantity fc-muted">{{ $line['minimum'] ?? '—' }}</td>
                                <td>
                                    @if ($line['state'] === 'rupture')
                                        <span class="inv-badge is-refused">Rupture prévue</span>
                                        <span class="inv-reason">À commander : {{ $line['to_order'] }}</span>
                                    @elseif ($line['state'] === 'below')
                                        <span class="inv-badge fc-badge-below">Sous le seuil</span>
                                        <span class="inv-reason">À commander : {{ $line['to_order'] }}</span>
                                    @else
                                        <span class="inv-badge is-confirmed">Suffisant</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="inv-panel al-panel-gap" aria-labelledby="fc-business-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="fc-business-title">Prévision issue des commandes et des achats</h2>
                <p>Vue globale par produit : demande client, approvisionnements en cours et disponible prévisionnel.</p>
            </div>
        </header>

        @if ($businessForecast === [])
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <p>Aucune commande client ni aucun achat en cours.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Prévision globale issue des commandes et des achats</caption>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col" class="inv-align-right">Commandée</th>
                            <th scope="col" class="inv-align-right">Achetée</th>
                            <th scope="col" class="inv-align-right">Disponible</th>
                            <th scope="col" class="inv-align-right">Seuil</th>
                            <th scope="col" class="inv-align-right">Prévisionnel</th>
                            <th scope="col">Alerte</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($businessForecast as $line)
                            <tr>
                                <td><span class="inv-id" title="{{ $line['product_id'] }}">{{ substr($line['product_id'], 0, 8) }}</span></td>
                                <td class="inv-align-right inv-quantity">{{ $line['quantity_ordered'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $line['quantity_purchased'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $line['quantity_available'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $line['threshold'] ?? '—' }}</td>
                                <td class="inv-align-right inv-quantity">{{ $line['forecast_available'] }}</td>
                                <td>
                                    @if ($line['below_threshold'])
                                        <span class="inv-badge is-refused">Sous le seuil</span>
                                    @else
                                        <span class="inv-badge is-confirmed">OK</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="inv-panel al-panel-gap" aria-labelledby="fc-receipts-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="fc-receipts-title">Réceptions attendues</h2>
                <p>Marchandises commandées aux fournisseurs et pas encore arrivées. « Réceptionner » les fait entrer en stock.</p>
            </div>
        </header>

        @can('inventory.movement.create')
            <form class="wh-form al-form" method="post" action="{{ url('/inventory/forecast/receipts') }}" novalidate>
                @csrf
                <h3 class="al-form-title">Prévoir une réception</h3>

                @if ($warehouses->isEmpty())
                    <p class="wh-hint">
                        Créez d'abord un entrepôt dans <a class="module-link" href="{{ url('/inventory/warehouses') }}">Entrepôts</a>.
                    </p>
                @else
                    <div class="fc-form-grid">
                        <div class="inv-field">
                            <label for="fc-warehouse">Entrepôt *</label>
                            <select id="fc-warehouse" name="warehouse_id" required>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') === $warehouse->id)>
                                        {{ $warehouse->code }} · {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="inv-field">
                            <label for="fc-product">Produit (identifiant) *</label>
                            <input
                                id="fc-product"
                                name="product_id"
                                type="text"
                                list="fc-products"
                                required
                                autocomplete="off"
                                value="{{ old('product_id') }}"
                                placeholder="Collez l'identifiant du Catalogue"
                                @error('product_id') aria-invalid="true" @enderror
                            >
                            <datalist id="fc-products">
                                @foreach ($knownProducts as $productId)
                                    <option value="{{ $productId }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div class="inv-field">
                            <label for="fc-quantity">Quantité *</label>
                            <input
                                id="fc-quantity"
                                name="quantity"
                                type="text"
                                inputmode="decimal"
                                required
                                value="{{ old('quantity') }}"
                                placeholder="50"
                                @error('quantity') aria-invalid="true" @enderror
                            >
                        </div>
                        <div class="inv-field">
                            <label for="fc-reference">Bon de commande</label>
                            <input
                                id="fc-reference"
                                name="reference"
                                type="text"
                                maxlength="64"
                                value="{{ old('reference') }}"
                                placeholder="BC-2026-0001"
                            >
                        </div>
                        <div class="inv-field">
                            <label for="fc-date">Date prévue</label>
                            <input id="fc-date" name="expected_on" type="date" value="{{ old('expected_on') }}">
                        </div>
                        <div class="al-form-actions">
                            <button class="inv-button inv-button-primary" type="submit">Enregistrer</button>
                        </div>
                    </div>
                @endif
            </form>
        @endcan

        @if ($pending->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucune réception attendue</strong>
                <p>Enregistrez les marchandises commandées pour les voir dans le stock prévisionnel.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Réceptions attendues</caption>
                    <thead>
                        <tr>
                            <th scope="col">Date prévue</th>
                            <th scope="col">Bon de commande</th>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col" class="inv-align-right">Quantité</th>
                            <th scope="col"><span class="inv-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $receipt)
                            <tr>
                                <td class="inv-date">
                                    {{ $receipt->expected_on?->format('d/m/Y') ?? 'Non précisée' }}
                                    @if ($receipt->expected_on !== null && $receipt->expected_on->isPast() && ! $receipt->expected_on->isToday())
                                        <span class="inv-badge is-refused fc-late">En retard</span>
                                    @endif
                                </td>
                                <td>{{ $receipt->reference ?? '—' }}</td>
                                <td><span class="inv-id" title="{{ $receipt->product_id }}">{{ substr($receipt->product_id, 0, 8) }}</span></td>
                                <td>{{ $names[$receipt->warehouse_id] ?? 'Entrepôt archivé' }}</td>
                                <td class="inv-align-right inv-quantity">{{ \Afree\Inventory\Domain\Quantity::of((string) $receipt->quantity)->format() }}</td>
                                <td class="inv-actions">
                                    @can('inventory.movement.create')
                                        <div class="wh-actions">
                                            <form
                                                method="post"
                                                action="{{ url('/inventory/forecast/receipts/'.$receipt->id.'/cancel') }}"
                                                x-data="confirmStocktake"
                                                data-message="Annuler cette réception attendue ? Elle ne comptera plus dans le prévisionnel."
                                                x-on:submit.prevent="submit"
                                            >
                                                @csrf
                                                <button class="inv-button wh-button-archive" type="submit">Annuler</button>
                                            </form>
                                            <form
                                                method="post"
                                                action="{{ url('/inventory/forecast/receipts/'.$receipt->id.'/receive') }}"
                                                x-data="confirmStocktake"
                                                data-message="Réceptionner cette marchandise ? La quantité entrera en stock."
                                                x-on:submit.prevent="submit"
                                            >
                                                @csrf
                                                <button class="inv-button fc-button-receive" type="submit">Réceptionner</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="inv-readonly">Lecture seule</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($recent->isNotEmpty())
            <details class="fc-history">
                <summary>Dernières réceptions traitées ({{ $recent->count() }})</summary>
                <ul>
                    @foreach ($recent as $receipt)
                        <li>
                            <span class="inv-id">{{ substr($receipt->product_id, 0, 8) }}</span>
                            · {{ \Afree\Inventory\Domain\Quantity::of((string) $receipt->quantity)->format() }}
                            · {{ $receipt->reference ?? 'sans référence' }} ·
                            @if ($receipt->status === \Afree\Inventory\Domain\ExpectedReceiptStatus::Received)
                                <strong>reçue le {{ $receipt->received_at?->format('d/m/Y H:i') }}</strong>
                            @else
                                annulée
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    <p class="page-footer">
        <a class="module-link" href="{{ url('/inventory/alerts') }}">← Alertes de stock</a>
        <a class="module-link" href="{{ url('/inventory/stocktakes') }}">Inventaires</a>
    </p>
@endsection
