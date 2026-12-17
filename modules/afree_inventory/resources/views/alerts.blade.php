@extends('layouts.app')

@section('title', 'Alertes de stock | Afree-ERP')
@section('breadcrumb', 'Alertes de stock')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-alerts.css') }}">
    <script defer src="{{ asset('js/inventory-alerts.js') }}"></script>
    <script defer src="{{ asset('js/alpine-csp.min.js') }}"></script>
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">Alertes de stock</h1>
            <p class="inv-description">
                Fixez un stock minimum par produit et par entrepôt. Quand le stock disponible
                (en stock moins réservé) passe sous ce minimum, une alerte est envoyée une seule fois,
                puis se réarme quand le stock remonte.
            </p>
        </div>
        <dl class="inv-counters" aria-label="Alertes et seuils">
            <div class="inv-counter al-counter-alert">
                <dt>En alerte</dt>
                <dd>{{ $counts['alerts'] }}</dd>
            </div>
            <div class="inv-counter is-released">
                <dt>Seuils suivis</dt>
                <dd>{{ $counts['thresholds'] }}</dd>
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
            <strong>Le seuil n'a pas été enregistré :</strong>
            <ul class="wh-error-list">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="inv-panel" aria-labelledby="al-alerts-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="al-alerts-title">Produits sous leur minimum</h2>
                <p>À réapprovisionner en priorité : le manque est la quantité à commander pour revenir au minimum.</p>
            </div>
        </header>

        @if ($alerts->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark al-ok-mark" aria-hidden="true">✓</span>
                <strong>Aucun produit en alerte</strong>
                <p>Tous les produits suivis ont un stock disponible au moins égal à leur minimum.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Produits dont le stock disponible est sous le minimum</caption>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col" class="inv-align-right">Disponible</th>
                            <th scope="col" class="inv-align-right">Minimum</th>
                            <th scope="col" class="inv-align-right">Manque</th>
                            <th scope="col">Alerte envoyée le</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alerts as $alert)
                            <tr class="al-row-alert">
                                <td><span class="inv-id" title="{{ $alert['product_id'] }}">{{ substr($alert['product_id'], 0, 8) }}</span></td>
                                <td>{{ $alert['warehouse'] }}</td>
                                <td class="inv-align-right inv-quantity al-low">{{ $alert['available'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $alert['minimum'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $alert['missing'] ?? '—' }}</td>
                                <td class="inv-date">{{ $alert['alerted_at'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="inv-panel al-panel-gap" aria-labelledby="al-thresholds-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="al-thresholds-title">Seuils minimum</h2>
                <p>{{ $thresholds->count() }} seuil(s) affiché(s). Les produits en alerte d'abord.</p>
            </div>
        </header>

        @can('inventory.alert.manage')
            <form class="wh-form al-form" method="post" action="{{ url('/inventory/alerts/thresholds') }}" novalidate>
                @csrf
                <h3 class="al-form-title">{{ $editing ? 'Modifier le seuil' : 'Fixer un seuil' }}</h3>

                @if ($warehouses->isEmpty())
                    <p class="wh-hint">
                        Créez d'abord un entrepôt dans <a class="module-link" href="{{ url('/inventory/warehouses') }}">Entrepôts</a>.
                    </p>
                @else
                    <div class="al-form-grid">
                        <div class="inv-field">
                            <label for="al-warehouse">Entrepôt *</label>
                            <select id="al-warehouse" name="warehouse_id" required @error('warehouse_id') aria-invalid="true" @enderror>
                                @foreach ($warehouses as $warehouse)
                                    <option
                                        value="{{ $warehouse->id }}"
                                        @selected(old('warehouse_id', $editing['warehouse_id'] ?? null) === $warehouse->id)
                                    >{{ $warehouse->code }} · {{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="inv-field">
                            <label for="al-product">Produit (identifiant) *</label>
                            <input
                                id="al-product"
                                name="product_id"
                                type="text"
                                list="al-products"
                                required
                                autocomplete="off"
                                value="{{ old('product_id', $editing['product_id'] ?? '') }}"
                                placeholder="Collez l'identifiant du Catalogue"
                                @error('product_id') aria-invalid="true" @enderror
                            >
                            <datalist id="al-products">
                                @foreach ($knownProducts as $productId)
                                    <option value="{{ $productId }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div class="inv-field">
                            <label for="al-minimum">Stock minimum *</label>
                            <input
                                id="al-minimum"
                                name="minimum_quantity"
                                type="text"
                                inputmode="decimal"
                                required
                                value="{{ old('minimum_quantity', $editing['minimum'] ?? '') }}"
                                placeholder="10"
                                @error('minimum_quantity') aria-invalid="true" @enderror
                            >
                        </div>

                        <div class="al-form-actions">
                            @if ($editing)
                                <a class="inv-button inv-button-ghost" href="{{ url('/inventory/alerts') }}">Annuler</a>
                            @endif
                            <button class="inv-button inv-button-primary" type="submit">Enregistrer le seuil</button>
                        </div>
                    </div>
                    <p class="wh-hint al-form-hint">
                        Un seul seuil par produit et par entrepôt : enregistrer un seuil existant le remplace.
                    </p>
                @endif
            </form>
        @endcan

        <form class="inv-filters al-filters" method="get" action="{{ url('/inventory/alerts') }}">
            <div class="inv-field">
                <label for="al-filter-warehouse">Entrepôt</label>
                <select id="al-filter-warehouse" name="warehouse">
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
                    <a class="inv-button inv-button-ghost" href="{{ url('/inventory/alerts') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if ($thresholds->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucun seuil pour le moment</strong>
                <p>Fixez un stock minimum pour qu'un produit soit surveillé.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Seuils minimum de l'organisation courante</caption>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col" class="inv-align-right">Disponible</th>
                            <th scope="col" class="inv-align-right">Minimum</th>
                            <th scope="col">État</th>
                            <th scope="col"><span class="inv-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($thresholds as $threshold)
                            <tr>
                                <td><span class="inv-id" title="{{ $threshold['product_id'] }}">{{ substr($threshold['product_id'], 0, 8) }}</span></td>
                                <td>{{ $threshold['warehouse'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $threshold['available'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $threshold['minimum'] }}</td>
                                <td>
                                    @if ($threshold['is_below'])
                                        <span class="inv-badge is-refused">Sous le seuil</span>
                                    @else
                                        <span class="inv-badge is-confirmed">Suffisant</span>
                                    @endif
                                </td>
                                <td class="inv-actions">
                                    @can('inventory.alert.manage')
                                        <div class="wh-actions">
                                            <a
                                                class="inv-button inv-button-ghost wh-button-edit"
                                                href="{{ url('/inventory/alerts?edit='.$threshold['id']) }}#al-thresholds-title"
                                            >Modifier</a>
                                            <form
                                                method="post"
                                                action="{{ url('/inventory/alerts/thresholds/'.$threshold['id'].'/delete') }}"
                                                x-data="deleteThreshold"
                                                data-label="{{ substr($threshold['product_id'], 0, 8) }} ({{ $threshold['warehouse'] }})"
                                                x-on:submit.prevent="submit"
                                            >
                                                @csrf
                                                <button class="inv-button wh-button-archive" type="submit">Supprimer</button>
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
    </section>

    <p class="page-footer">
        <a class="module-link" href="{{ url('/inventory/warehouses') }}">← Entrepôts</a>
        <a class="module-link" href="/">Tableau de bord</a>
    </p>
@endsection
