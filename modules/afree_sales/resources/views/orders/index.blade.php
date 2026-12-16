@extends('layouts.app')

@section('title', __('sales::ui.orders.index.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.orders.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-orders-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.eyebrow') }}</p>
                <h1 id="sales-orders-title">{{ __('sales::ui.orders.index.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.orders.index.description') }}</p>
                <div class="sales-actions">
                    @if ($abilities['orders_create'])
                        <a class="button button-primary" href="{{ route('sales.orders.create') }}">{{ __('sales::ui.orders.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('sales::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('sales'))
                <p class="notice notice-error" role="alert">{{ $errors->first('sales') }}</p>
            @endif

            <section class="sales-panel" aria-labelledby="sales-orders-filters-title">
                <h2 id="sales-orders-filters-title">{{ __('sales::ui.orders.index.filters_title') }}</h2>
                <form class="sales-filters" method="get" action="{{ route('sales.orders.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('sales::ui.orders.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('sales::ui.orders.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-status">{{ __('sales::ui.orders.index.all_statuses') }}</label>
                        <select id="filter-status" name="status">
                            <option value="">{{ __('sales::ui.orders.index.all_statuses') }}</option>
                            @foreach (\Afree\Sales\Domain\SalesOrderStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('sales::ui.order_status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sales-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('sales::ui.orders.index.apply') }}</button>
                        <a class="button" href="{{ route('sales.orders.index') }}">{{ __('sales::ui.orders.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="sales-panel" aria-labelledby="sales-orders-list-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-orders-list-title">{{ __('sales::ui.orders.index.list_title') }}</h2>
                    <span class="sales-count">{{ trans_choice('sales::ui.orders.index.count', $orders->total(), ['count' => $orders->total()]) }}</span>
                </header>

                @if ($orders->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.orders.index.empty') }}</strong>
                        <p>{{ __('sales::ui.orders.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('sales::ui.common.number') }}</th>
                                    <th scope="col">{{ __('sales::ui.orders.show.customer') }}</th>
                                    <th scope="col">{{ __('sales::ui.orders.show.expected_delivery_date') }}</th>
                                    <th scope="col">{{ __('sales::ui.orders.show.total') }}</th>
                                    <th scope="col">{{ __('sales::ui.common.status') }}</th>
                                    <th scope="col">{{ __('sales::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td><a class="sales-link" href="{{ route('sales.orders.show', ['order' => $order->id]) }}">{{ $order->number }}</a></td>
                                        <td>{{ $order->customer_name }}</td>
                                        <td>{{ $order->expected_delivery_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $order->total, '0', 2), $order->currency) }}</td>
                                        <td><span class="sales-status sales-status-{{ $order->status }}">{{ __('sales::ui.order_status.'.$order->status) }}</span></td>
                                        <td>
                                            <div class="sales-row-actions">
                                                <a class="sales-link" href="{{ route('sales.orders.show', ['order' => $order->id]) }}">{{ __('sales::ui.common.view') }}</a>
                                                @if ($abilities['orders_update'] && $order->statusEnum()->isEditable())
                                                    <a class="sales-link" href="{{ route('sales.orders.edit', ['order' => $order->id]) }}">{{ __('sales::ui.common.edit') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('sales::_pagination', ['paginator' => $orders, 'label' => __('sales::ui.orders.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
