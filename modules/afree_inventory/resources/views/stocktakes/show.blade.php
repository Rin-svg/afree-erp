@extends('layouts.app')

@section('title', 'Inventaire | Afree-ERP')
@section('breadcrumb', 'Inventaire')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-stocktakes.css') }}">
    <script defer src="{{ asset('js/inventory-stocktakes.js') }}"></script>
    <script defer src="{{ asset('js/alpine-csp.min.js') }}"></script>
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">Inventaire — {{ $warehouse }}</h1>
            <p class="inv-description">
                {{ $adjustment->reason ?? 'Sans motif' }} · créé le {{ $adjustment->created_at->format('d/m/Y H:i') }}
                @if ($adjustment->validated_at)
                    · validé le {{ $adjustment->validated_at->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>
        <div class="st-hero-status">
            @include('afree_inventory::stocktakes.status', ['status' => $adjustment->status])
        </div>
    </section>

    @if (session('status'))
        <p class="inv-flash inv-flash-success" role="status">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="inv-flash inv-flash-error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="inv-panel" aria-labelledby="st-lines-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="st-lines-title">Produits comptés</h2>
                <p>
                    @if ($isDraft)
                        Brouillon : l'écart est calculé avec le stock actuel et sera figé à la validation.
                    @else
                        Écart = quantité comptée − stock théorique au moment de la validation.
                    @endif
                </p>
            </div>
        </header>

        <div class="inv-table-wrapper">
            <table class="inv-table">
                <caption class="inv-visually-hidden">Lignes de l'inventaire</caption>
                <thead>
                    <tr>
                        <th scope="col">Produit</th>
                        <th scope="col" class="inv-align-right">Stock théorique</th>
                        <th scope="col" class="inv-align-right">Compté</th>
                        <th scope="col" class="inv-align-right">Écart</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            <td><span class="inv-id" title="{{ $line['product_id'] }}">{{ substr($line['product_id'], 0, 8) }}</span></td>
                            <td class="inv-align-right inv-quantity">{{ $line['expected'] ?? '—' }}</td>
                            <td class="inv-align-right inv-quantity">{{ $line['counted'] }}</td>
                            <td class="inv-align-right inv-quantity st-diff-{{ $line['direction'] }}">
                                @if ($line['difference'] === null)
                                    —
                                @elseif ($line['direction'] === 'up')
                                    +{{ $line['difference'] }}
                                @else
                                    {{ $line['difference'] }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($isDraft)
            <div class="wh-form-actions st-actions">
                @can('inventory.adjustment.create')
                    <form
                        method="post"
                        action="{{ url('/inventory/stocktakes/'.$adjustment->id.'/cancel') }}"
                        x-data="confirmStocktake"
                        data-message="Annuler cet inventaire ? Le stock ne sera pas modifié."
                        x-on:submit.prevent="submit"
                    >
                        @csrf
                        <button class="inv-button st-button-cancel" type="submit">Annuler l'inventaire</button>
                    </form>
                @endcan
                @can('inventory.adjustment.validate')
                    <form
                        method="post"
                        action="{{ url('/inventory/stocktakes/'.$adjustment->id.'/validate') }}"
                        x-data="confirmStocktake"
                        data-message="Valider cet inventaire ? Le stock réel sera corrigé avec les écarts affichés. Cette action est définitive."
                        x-on:submit.prevent="submit"
                    >
                        @csrf
                        <button class="inv-button inv-button-primary" type="submit">Valider et corriger le stock</button>
                    </form>
                @endcan
            </div>
        @endif
    </section>

    <p class="page-footer">
        <a class="module-link" href="{{ url('/inventory/stocktakes') }}">← Inventaires</a>
    </p>
@endsection
