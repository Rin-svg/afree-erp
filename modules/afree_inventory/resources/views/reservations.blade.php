@extends('layouts.app')

@section('title', 'Réservations de stock | Afree-ERP')
@section('breadcrumb', 'Réservations de stock')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <script defer src="{{ asset('js/inventory-reservations.js') }}"></script>
    <script defer src="{{ asset('js/alpine-csp.min.js') }}"></script>
@endsection

@section('content')
    @include('afree_inventory::_nav')

    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et réservations</span>
            <h1 id="inv-title">Réservations de stock</h1>
            <p class="inv-description">
                Suivez les demandes de réservation des commandes : quantité confirmée, refusée faute de stock,
                livrée (consommée par la livraison) ou libérée. Une réservation confirmée immobilise la quantité
                jusqu'à sa livraison ou sa libération.
            </p>
        </div>
        <dl class="inv-counters" aria-label="Nombre de réservations par état">
            <div class="inv-counter is-confirmed">
                <dt>Réservées</dt>
                <dd>{{ $counts['confirmed'] }}</dd>
            </div>
            <div class="inv-counter is-delivered">
                <dt>Livrées</dt>
                <dd>{{ $counts['delivered'] }}</dd>
            </div>
            <div class="inv-counter is-refused">
                <dt>Refusées</dt>
                <dd>{{ $counts['refused'] }}</dd>
            </div>
            <div class="inv-counter is-released">
                <dt>Libérées</dt>
                <dd>{{ $counts['released'] }}</dd>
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
                <h2 id="inv-list-title">Réservations de votre organisation</h2>
                <p>{{ $reservations->count() }} ligne(s) affichée(s), 50 au maximum. Les plus récentes d'abord.</p>
            </div>
        </header>

        <form class="inv-filters" id="inv-filters" method="get" action="{{ url('/inventory') }}">
            <div class="inv-field">
                <label for="inv-search">Rechercher</label>
                <input
                    id="inv-search"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Commande, produit ou entrepôt (début d'identifiant)"
                    autocomplete="off"
                >
            </div>
            <div class="inv-field">
                <label for="inv-status">État</label>
                <select id="inv-status" name="status">
                    <option value="" @selected($status === '')>Tous les états</option>
                    <option value="confirmed" @selected($status === 'confirmed')>Réservé</option>
                    <option value="delivered" @selected($status === 'delivered')>Livré</option>
                    <option value="refused" @selected($status === 'refused')>Refusé</option>
                    <option value="released" @selected($status === 'released')>Libéré</option>
                </select>
            </div>
            <div class="inv-filters-actions">
                <button class="inv-button inv-button-primary" type="submit">Filtrer</button>
                @if ($search !== '' || $status !== '')
                    <a class="inv-button inv-button-ghost" href="{{ url('/inventory') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if ($reservations->isEmpty())
            <div class="inv-empty">
                <span class="inv-empty-mark" aria-hidden="true">◫</span>
                <strong>Aucune réservation pour le moment</strong>
                <p>
                    Une réservation apparaît ici quand le module Ventes demande du stock pour une ligne de commande,
                    ou quand vous créez une réservation par l'API.
                </p>
            </div>
        @else
            <div class="inv-table-wrapper">
                <table class="inv-table">
                    <caption class="inv-visually-hidden">Réservations de stock de l'organisation courante</caption>
                    <thead>
                        <tr>
                            <th scope="col">Commande</th>
                            <th scope="col">Produit</th>
                            <th scope="col">Entrepôt</th>
                            <th scope="col" class="inv-align-right">Quantité</th>
                            <th scope="col">État</th>
                            <th scope="col">Créée le</th>
                            <th scope="col"><span class="inv-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservations as $reservation)
                            <tr>
                                <td>
                                    <span class="inv-id" title="{{ $reservation->sales_order_id }}">
                                        {{ \Afree\Inventory\Infrastructure\Reservation::shortenId($reservation->sales_order_id) }}
                                    </span>
                                    @if ($reservation->sales_order_line_id !== null)
                                        <small class="inv-id-note">
                                            ligne {{ \Afree\Inventory\Infrastructure\Reservation::shortenId($reservation->sales_order_line_id) }}
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <span class="inv-id" title="{{ $reservation->product_id }}">
                                        {{ \Afree\Inventory\Infrastructure\Reservation::shortenId($reservation->product_id) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="inv-id" title="{{ $reservation->warehouse_id }}">
                                        {{ \Afree\Inventory\Infrastructure\Reservation::shortenId($reservation->warehouse_id) }}
                                    </span>
                                </td>
                                <td class="inv-align-right inv-quantity">{{ $reservation->quantity }}</td>
                                <td>
                                    <span class="inv-badge {{ $reservation->status->cssClass() }}">{{ $reservation->status->label() }}</span>
                                    @if ($reservation->refusal_reason !== null)
                                        <small class="inv-reason">{{ $reservation->refusal_reason }}</small>
                                    @endif
                                </td>
                                <td class="inv-date">{{ $reservation->createdLabel() }}</td>
                                <td class="inv-actions">
                                    @if ($reservation->status === \Afree\Inventory\Domain\Reservations\ReservationStatus::Confirmed)
                                        @can('inventory.reservation.manage')
                                            <form
                                                method="post"
                                                action="{{ url('/inventory/reservations/'.$reservation->id.'/release') }}"
                                                x-data="releaseForm"
                                                data-label="{{ $reservation->quantity }} du produit {{ \Afree\Inventory\Infrastructure\Reservation::shortenId($reservation->product_id) }}"
                                                x-on:submit="submit"
                                            >
                                                @csrf
                                                <button class="inv-button inv-button-small" type="submit">Libérer</button>
                                            </form>
                                        @else
                                            <span class="inv-readonly">Lecture seule</span>
                                        @endcan
                                    @elseif ($reservation->status === \Afree\Inventory\Domain\Reservations\ReservationStatus::Delivered)
                                        <span class="inv-readonly">Livrée le {{ $reservation->delivered_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                    @elseif ($reservation->released_at !== null)
                                        <span class="inv-readonly">Libérée le {{ $reservation->released_at->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="inv-readonly">—</span>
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
        <a class="module-link" href="/">← Retour au tableau de bord</a>
    </p>
@endsection