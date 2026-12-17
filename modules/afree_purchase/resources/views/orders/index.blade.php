@extends('layouts.app')

@section('title', 'Commandes d’achat | Afree-ERP')
@section('breadcrumb', 'Achats')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="purchase-orders-title">
            <header class="page-heading">
                <p class="billing-eyebrow">Achats</p>
                <h1 id="purchase-orders-title">Commandes d’achat</h1>
                <p class="page-description">Toutes les commandes fournisseurs de votre organisation : brouillons, commandes approuvées et réceptions.</p>
                <div class="billing-actions">
                    @if ($abilities['create'])
                        <a class="button button-primary" href="{{ route('purchase.orders.create') }}">Nouvelle commande</a>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p class="notice notice-error" role="alert">{{ session('error') }}</p>
            @endif

            <section class="billing-panel" aria-labelledby="purchase-orders-list-title">
                <header class="billing-panel-heading">
                    <h2 id="purchase-orders-list-title">Liste des commandes d’achat</h2>
                    <span class="billing-count">{{ $orders->count() }} commande(s)</span>
                </header>

                @if ($orders->isEmpty())
                    <div class="billing-empty">
                        <strong>Aucune commande d’achat pour le moment.</strong>
                        <p>Créez une première commande fournisseur pour commencer.</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Référence</th>
                                    <th scope="col">Fournisseur</th>
                                    <th scope="col">Livraison prévue</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Statut</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td><a class="billing-link" href="{{ route('purchase.orders.show', ['order' => $order->id]) }}">{{ $order->reference }}</a></td>
                                        <td>{{ $order->supplier_name }}</td>
                                        <td>{{ $order->expected_delivery_on?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ number_format((float) $order->total_amount, 2, ',', ' ') }} {{ $order->currency }}</td>
                                        <td><span class="billing-status billing-status-{{ $order->status->value }}">{{ $order->status->label() }}</span></td>
                                        <td>
                                            <a class="billing-link" href="{{ route('purchase.orders.show', ['order' => $order->id]) }}">Voir</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </section>
    </div>
@endsection
