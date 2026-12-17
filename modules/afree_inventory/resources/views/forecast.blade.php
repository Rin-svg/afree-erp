@extends('layouts.app')

@section('title', 'Stock prévisionnel | Afree-ERP')
@section('breadcrumb', 'Stock prévisionnel')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="forecast-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et approvisionnements</span>
            <h1 id="forecast-title">Stock prévisionnel</h1>
            <p class="inv-description">
                Pour chaque produit : la quantité commandée par les clients, la quantité achetée restant à recevoir,
                le stock disponible (physique moins réservé) et le seuil d'alerte. Le disponible prévisionnel
                anticipe les achats et les commandes en cours.
            </p>
        </div>
    </section>

    <section class="inv-panel" aria-labelledby="forecast-list-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="forecast-list-title">Prévision par produit</h2>
                <p>{{ count($rows) }} produit(s). Le seuil est la somme des seuils d'alerte des entrepôts actifs.</p>
            </div>
        </header>

        @if ($rows === [])
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <p>Aucun stock ni commande en cours pour votre organisation.</p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Stock prévisionnel par produit</caption>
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
                        @foreach ($rows as $row)
                            <tr>
                                <td><span class="inv-id" title="{{ $row['product_id'] }}">{{ substr($row['product_id'], 0, 8) }}</span></td>
                                <td class="inv-align-right inv-quantity">{{ $row['quantity_ordered'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $row['quantity_purchased'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $row['quantity_available'] }}</td>
                                <td class="inv-align-right inv-quantity">{{ $row['threshold'] ?? '—' }}</td>
                                <td class="inv-align-right inv-quantity">{{ $row['forecast_available'] }}</td>
                                <td>
                                    @if ($row['below_threshold'])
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

    <p class="page-footer">
        <a class="module-link" href="{{ route('inventory.web.reservations') }}">← Réservations de stock</a>
        <a class="module-link" href="/">Retour au tableau de bord</a>
    </p>
@endsection
