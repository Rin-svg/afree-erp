@extends('layouts.app')

@section('title', __('purchase::ui.orders.index.title').' | Afree-ERP')
@section('breadcrumb', __('purchase::ui.orders.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/purchase.css') }}">
@endsection

@section('content')
    <div class="purchase-page">
        <section class="page-section" aria-labelledby="purchase-orders-title">
            <header class="page-heading">
                <p class="purchase-eyebrow">{{ __('purchase::ui.eyebrow') }}</p>
                <h1 id="purchase-orders-title">{{ __('purchase::ui.orders.index.heading') }}</h1>
                <p class="page-description">{{ __('purchase::ui.orders.index.description') }}</p>
                <div class="purchase-actions">
                    @if ($abilities['orders_create'])
                        <a class="button button-primary" href="{{ route('purchase.orders.create') }}">{{ __('purchase::ui.orders.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('purchase::purchase._nav', ['current' => 'orders'])

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="purchase-panel" aria-labelledby="purchase-orders-filters-title">
                <h2 id="purchase-orders-filters-title">{{ __('purchase::ui.orders.index.filters_title') }}</h2>
                <form class="purchase-filters" method="get" action="{{ route('purchase.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('purchase::ui.orders.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('purchase::ui.orders.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-status">{{ __('purchase::ui.orders.index.all_statuses') }}</label>
                        <select id="filter-status" name="status">
                            <option value="">{{ __('purchase::ui.orders.index.all_statuses') }}</option>
                            @foreach (\Afree\Purchase\Domain\PurchaseOrderStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('purchase::ui.status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="purchase-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('purchase::ui.orders.index.apply') }}</button>
                        <a class="button" href="{{ route('purchase.index') }}">{{ __('purchase::ui.orders.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="purchase-panel" aria-labelledby="purchase-orders-list-title">
                <header class="purchase-panel-heading">
                    <h2 id="purchase-orders-list-title">{{ __('purchase::ui.orders.index.list_title') }}</h2>
                    <span class="purchase-count">{{ trans_choice('purchase::ui.orders.index.count', $orders->total(), ['count' => $orders->total()]) }}</span>
                </header>

                @if ($orders->isEmpty())
                    <div class="purchase-empty">
                        <strong>{{ __('purchase::ui.orders.index.empty') }}</strong>
                        <p>{{ __('purchase::ui.orders.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('purchase::ui.receipts.number') }}</th>
                                    <th scope="col">{{ __('purchase::ui.orders.show.supplier') }}</th>
                                    <th scope="col">{{ __('purchase::ui.orders.form.expected_date') }}</th>
                                    <th scope="col">{{ __('purchase::ui.orders.show.total') }}</th>
                                    <th scope="col">{{ __('purchase::ui.orders.show.title') }}</th>
                                    <th scope="col">{{ __('purchase::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td><a class="purchase-link" href="{{ route('purchase.orders.show', ['order' => $order->id]) }}">{{ $order->number }}</a></td>
                                        <td>@include('purchase::purchase._supplier', ['supplierId' => $order->supplier_id])</td>
                                        <td>{{ $order->expected_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Afree\Purchase\Http\Web\MoneyFormat::display($order->money()->amount(), $order->currency) }}</td>
                                        <td><span class="purchase-status purchase-status-{{ $order->status }}">{{ __('purchase::ui.status.'.$order->status) }}</span></td>
                                        <td>
                                            <div class="purchase-row-actions">
                                                <a class="purchase-link" href="{{ route('purchase.orders.show', ['order' => $order->id]) }}">{{ __('purchase::ui.common.view') }}</a>
                                                @if ($abilities['orders_update'] && $order->statusEnum()->isEditable())
                                                    <a class="purchase-link" href="{{ route('purchase.orders.edit', ['order' => $order->id]) }}">{{ __('purchase::ui.common.edit') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('purchase::purchase._pagination', ['paginator' => $orders, 'label' => __('purchase::ui.orders.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
