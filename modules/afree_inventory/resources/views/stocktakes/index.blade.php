@extends('layouts.app')

@section('title', 'Inventaires | Afree-ERP')
@section('breadcrumb', 'Inventaires')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-stocktakes.css') }}">
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">Inventaires</h1>
            <p class="inv-description">
                Comptez ce qui se trouve réellement dans un entrepôt. L'inventaire reste un brouillon
                jusqu'à sa validation : l'application calcule alors l'écart avec le stock théorique
                et corrige le stock.
            </p>
        </div>
        <dl class="inv-counters" aria-label="Inventaires par état">
            <div class="inv-counter st-counter-draft">
                <dt>Brouillons</dt>
                <dd>{{ $counts['draft'] }}</dd>
            </div>
            <div class="inv-counter is-confirmed">
                <dt>Validés</dt>
                <dd>{{ $counts['validated'] }}</dd>
            </div>
            <div class="inv-counter is-released">
                <dt>Annulés</dt>
                <dd>{{ $counts['cancelled'] }}</dd>
            </div>
        </dl>
    </section>

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="inv-panel" aria-labelledby="st-list-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="st-list-title">Inventaires de votre organisation</h2>
                <p>{{ $adjustments->count() }} inventaire(s) affiché(s), les plus récents d'abord.</p>
            </div>
            @can('inventory.adjustment.create')
                <a class="inv-button inv-button-primary" href="{{ url('/inventory/stocktakes/create') }}">Nouvel inventaire</a>
            @endcan
        </header>

        <form class="inv-filters st-filters" method="get" action="{{ url('/inventory/stocktakes') }}">
            <div class="inv-field">
                <label for="st-status">État</label>
                <select id="st-status" name="status">
                    <option value="">Tous les états</option>
                    <option value="draft" @selected($status === 'draft')>Brouillon</option>
                    <option value="validated" @selected($status === 'validated')>Validé</option>
                    <option value="cancelled" @selected($status === 'cancelled')>Annulé</option>
                </select>
            </div>
            <div class="inv-filters-actions">
                <button class="inv-button inv-button-primary" type="submit">Filtrer</button>
                @if ($status !== '')
                    <a class="inv-button inv-button-ghost" href="{{ url('/inventory/stocktakes') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if ($adjustments->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucun inventaire pour le moment</strong>
                <p>Lancez un inventaire pour comparer le stock réel au stock enregistré.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Inventaires physiques de l'organisation courante</caption>
                    <thead>
                        <tr>
                            <th scope="col">Créé le</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col">Motif</th>
                            <th scope="col" class="inv-align-right">Produits comptés</th>
                            <th scope="col">État</th>
                            <th scope="col"><span class="inv-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adjustments as $adjustment)
                            <tr>
                                <td class="inv-date">{{ $adjustment->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $warehouses[$adjustment->warehouse_id] ?? 'Entrepôt archivé' }}</td>
                                <td>{{ $adjustment->reason ?? '—' }}</td>
                                <td class="inv-align-right inv-quantity">{{ $adjustment->lines_count }}</td>
                                <td>@include('afree_inventory::stocktakes.status', ['status' => $adjustment->status])</td>
                                <td class="inv-actions">
                                    <a
                                        class="inv-button inv-button-ghost st-button-open"
                                        href="{{ url('/inventory/stocktakes/'.$adjustment->id) }}"
                                    >Ouvrir</a>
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
        <a class="module-link" href="{{ url('/inventory/alerts') }}">Alertes de stock</a>
    </p>
@endsection
