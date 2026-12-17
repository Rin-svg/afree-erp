@extends('layouts.app')

@section('title', 'Entrepôts | Afree-ERP')
@section('breadcrumb', 'Entrepôts')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
    <script defer src="{{ asset('js/inventory-warehouses.js') }}"></script>
    <script defer src="{{ asset('js/alpine-csp.min.js') }}"></script>
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">Entrepôts</h1>
            <p class="inv-description">
                Les lieux où votre stock est rangé. Chaque produit en stock appartient à un entrepôt ;
                l'entrepôt par défaut est utilisé quand aucun autre n'est précisé.
            </p>
        </div>
        <dl class="inv-counters" aria-label="Nombre d'entrepôts">
            <div class="inv-counter is-confirmed">
                <dt>Actifs</dt>
                <dd>{{ $counts['active'] }}</dd>
            </div>
            <div class="inv-counter is-released">
                <dt>Archivés</dt>
                <dd>{{ $counts['archived'] }}</dd>
            </div>
        </dl>
    </section>

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="inv-panel" aria-labelledby="inv-list-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="inv-list-title">{{ $showArchived ? 'Entrepôts archivés' : 'Entrepôts actifs' }}</h2>
                <p>{{ $warehouses->count() }} entrepôt(s) affiché(s). L'entrepôt par défaut d'abord, puis par code.</p>
            </div>
            @can('inventory.warehouse.manage')
                <a class="inv-button inv-button-primary" href="{{ url('/inventory/warehouses/create') }}">Nouvel entrepôt</a>
            @endcan
        </header>

        <form class="inv-filters" method="get" action="{{ url('/inventory/warehouses') }}">
            <div class="inv-field">
                <label for="wh-search">Rechercher</label>
                <input
                    id="wh-search"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Code, nom ou adresse"
                    autocomplete="off"
                >
            </div>
            <div class="inv-field">
                <label for="wh-archived">Afficher</label>
                <select id="wh-archived" name="archived">
                    <option value="0" @selected(! $showArchived)>Entrepôts actifs</option>
                    <option value="1" @selected($showArchived)>Entrepôts archivés</option>
                </select>
            </div>
            <div class="inv-filters-actions">
                <button class="inv-button inv-button-primary" type="submit">Filtrer</button>
                @if ($search !== '' || $showArchived)
                    <a class="inv-button inv-button-ghost" href="{{ url('/inventory/warehouses') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if ($warehouses->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                @if ($showArchived)
                    <strong>Aucun entrepôt archivé</strong>
                    <p>Un entrepôt archivé n'accepte plus de stock, mais son historique reste consultable.</p>
                @else
                    <strong>Aucun entrepôt pour le moment</strong>
                    <p>Créez votre premier entrepôt : il deviendra automatiquement l'entrepôt par défaut.</p>
                @endif
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Entrepôts de l'organisation courante</caption>
                    <thead>
                        <tr>
                            <th scope="col">Code</th>
                            <th scope="col">Nom</th>
                            <th scope="col">Adresse</th>
                            <th scope="col" class="inv-align-right">Produits en stock</th>
                            <th scope="col">Statut</th>
                            <th scope="col">{{ $showArchived ? 'Archivé le' : 'Créé le' }}</th>
                            <th scope="col"><span class="inv-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($warehouses as $warehouse)
                            <tr>
                                <td><strong class="wh-code">{{ $warehouse->code }}</strong></td>
                                <td>{{ $warehouse->name }}</td>
                                <td class="wh-address">{{ $warehouse->address ?? '—' }}</td>
                                <td class="inv-align-right inv-quantity">{{ $productCounts[$warehouse->id] ?? 0 }}</td>
                                <td>
                                    @if ($showArchived)
                                        <span class="inv-badge is-released">Archivé</span>
                                    @elseif ($warehouse->is_default)
                                        <span class="inv-badge is-confirmed">Par défaut</span>
                                    @else
                                        <span class="inv-badge wh-badge-active">Actif</span>
                                    @endif
                                </td>
                                <td class="inv-date">
                                    {{ ($showArchived ? $warehouse->deleted_at : $warehouse->created_at)?->format('d/m/Y H:i') }}
                                </td>
                                <td class="inv-actions">
                                    @if ($showArchived)
                                        <span class="inv-readonly">Lecture seule</span>
                                    @else
                                        @can('inventory.warehouse.manage')
                                            <div class="wh-actions">
                                                <a
                                                    class="inv-button inv-button-ghost wh-button-edit"
                                                    href="{{ url('/inventory/warehouses/'.$warehouse->id.'/edit') }}"
                                                >Modifier</a>
                                                <form
                                                    method="post"
                                                    action="{{ url('/inventory/warehouses/'.$warehouse->id.'/archive') }}"
                                                    x-data="archiveForm"
                                                    data-label="{{ $warehouse->code }} « {{ $warehouse->name }} »"
                                                    data-default="{{ $warehouse->is_default ? '1' : '0' }}"
                                                    x-on:submit.prevent="submit"
                                                >
                                                    @csrf
                                                    <button class="inv-button wh-button-archive" type="submit">Archiver</button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="inv-readonly">Lecture seule</span>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="page-footer">
        <a class="module-link" href="{{ url('/inventory') }}">← Réservations de stock</a>
        <a class="module-link" href="/">Tableau de bord</a>
    </p>
@endsection
