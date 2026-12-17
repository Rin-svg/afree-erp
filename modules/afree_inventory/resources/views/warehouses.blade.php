@extends('layouts.app')

@section('title', 'Entrepôts | Afree-ERP')
@section('breadcrumb', 'Entrepôts')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks</span>
            <h1 id="inv-title">Entrepôts</h1>
            <p class="inv-description">Lieux où votre organisation stocke ses produits. Le premier entrepôt créé devient l’entrepôt par défaut.</p>
        </div>
    </section>

    @include('afree_inventory::_nav')

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->has('warehouse'))
        <p class="inv-flash inv-flash-error" role="alert">{{ $errors->first('warehouse') }}</p>
    @endif

    @can('inventory.warehouse.manage')
        <section class="inv-panel" aria-labelledby="inv-warehouse-new-title">
            <header class="inv-panel-heading">
                <div>
                    <h2 id="inv-warehouse-new-title">Ajouter un entrepôt</h2>
                    <p>Code court (lettres, chiffres, tiret), nom et adresse facultative.</p>
                </div>
            </header>
            <form class="inv-filters" method="post" action="{{ route('inventory.web.warehouses.store') }}">
                @csrf
                <div class="inv-field">
                    <label for="warehouse-code">Code</label>
                    <input id="warehouse-code" name="code" type="text" maxlength="32" required value="{{ old('code') }}" placeholder="Ex. DLA-01">
                    @error('code')<small class="inv-reason">{{ $message }}</small>@enderror
                </div>
                <div class="inv-field">
                    <label for="warehouse-name">Nom</label>
                    <input id="warehouse-name" name="name" type="text" maxlength="200" required value="{{ old('name') }}" placeholder="Ex. Entrepôt de Douala">
                    @error('name')<small class="inv-reason">{{ $message }}</small>@enderror
                </div>
                <div class="inv-field">
                    <label for="warehouse-address">Adresse (facultatif)</label>
                    <input id="warehouse-address" name="address" type="text" maxlength="500" value="{{ old('address') }}">
                </div>
                <div class="inv-filters-actions">
                    <button class="inv-button inv-button-primary" type="submit">Créer l’entrepôt</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="inv-panel" aria-labelledby="inv-warehouses-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="inv-warehouses-title">Liste des entrepôts</h2>
                <p>{{ $warehouses->count() }} entrepôt(s) actif(s).</p>
            </div>
        </header>

        @if ($warehouses->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">⌂</span>
                <strong>Aucun entrepôt</strong>
                <p>Créez un premier entrepôt pour pouvoir enregistrer du stock et livrer des commandes.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th scope="col">Code</th>
                            <th scope="col">Nom</th>
                            <th scope="col">Adresse</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($warehouses as $warehouse)
                            <tr>
                                <td><span class="inv-id">{{ $warehouse->code }}</span></td>
                                <td>{{ $warehouse->name }}</td>
                                <td>{{ $warehouse->address ?? '—' }}</td>
                                <td>
                                    @if ($warehouse->is_default)
                                        <span class="inv-badge is-confirmed">Par défaut</span>
                                    @else
                                        <span class="inv-badge is-released">Actif</span>
                                    @endif
                                </td>
                                <td class="inv-actions">
                                    @can('inventory.warehouse.manage')
                                        <form method="post" action="{{ route('inventory.web.warehouses.destroy', ['warehouse' => $warehouse->id]) }}" onsubmit="return confirm('Archiver cet entrepôt ? Il ne sera plus proposé dans les listes.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inv-button inv-button-small" type="submit">Archiver</button>
                                        </form>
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
        <a class="module-link" href="/">← Retour au tableau de bord</a>
    </p>
@endsection
