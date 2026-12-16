@extends('layouts.app')

@section('title', __('sales::ui.overview.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.eyebrow') }}</p>
                <h1 id="sales-title">{{ __('sales::ui.overview.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.overview.description') }}</p>
                <div class="sales-actions">
                    @if ($abilities['quotes_create'])
                        <a class="button button-primary" href="{{ route('sales.quotes.create') }}">{{ __('sales::ui.quotes.index.new') }}</a>
                    @endif
                    @if ($abilities['orders_create'])
                        <a class="button" href="{{ route('sales.orders.create') }}">{{ __('sales::ui.orders.index.new') }}</a>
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

            <div class="sales-stats">
                <article class="sales-stat">
                    <span class="sales-stat-label">{{ __('sales::ui.overview.quotes_total') }}</span>
                    <strong class="sales-stat-value">{{ $quotes->total() }}</strong>
                    <a class="sales-link" href="{{ route('sales.quotes.index') }}">{{ __('sales::ui.overview.see_quotes') }} →</a>
                </article>
                <article class="sales-stat">
                    <span class="sales-stat-label">{{ __('sales::ui.overview.orders_total') }}</span>
                    <strong class="sales-stat-value">{{ $orders->total() }}</strong>
                    <a class="sales-link" href="{{ route('sales.orders.index') }}">{{ __('sales::ui.overview.see_orders') }} →</a>
                </article>
            </div>

            <section class="sales-panel" aria-labelledby="sales-recent-quotes-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-recent-quotes-title">{{ __('sales::ui.overview.recent_quotes') }}</h2>
                    <a class="sales-link" href="{{ route('sales.quotes.index') }}">{{ __('sales::ui.overview.see_quotes') }}</a>
                </header>
                @if ($quotes->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.overview.no_quotes') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('sales::ui.common.number') }}</th>
                                    <th scope="col">{{ __('sales::ui.quotes.show.customer') }}</th>
                                    <th scope="col">{{ __('sales::ui.quotes.show.valid_until') }}</th>
                                    <th scope="col">{{ __('sales::ui.quotes.show.total') }}</th>
                                    <th scope="col">{{ __('sales::ui.common.status') }}</th>
                                    <th scope="col">{{ __('sales::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($quotes as $quote)
                                    <tr>
                                        <td><a class="sales-link" href="{{ route('sales.quotes.show', ['quote' => $quote->id]) }}">{{ $quote->number }}</a></td>
                                        <td>{{ $quote->customer_name }}</td>
                                        <td>{{ $quote->valid_until?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $quote->total, '0', 2), $quote->currency) }}</td>
                                        <td><span class="sales-status sales-status-{{ $quote->status }}">{{ __('sales::ui.quote_status.'.$quote->status) }}</span></td>
                                        <td><a class="sales-link" href="{{ route('sales.quotes.show', ['quote' => $quote->id]) }}">{{ __('sales::ui.common.view') }}</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="sales-panel" aria-labelledby="sales-recent-orders-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-recent-orders-title">{{ __('sales::ui.overview.recent_orders') }}</h2>
                    <a class="sales-link" href="{{ route('sales.orders.index') }}">{{ __('sales::ui.overview.see_orders') }}</a>
                </header>
                @if ($orders->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.overview.no_orders') }}</strong>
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
                                        <td><a class="sales-link" href="{{ route('sales.orders.show', ['order' => $order->id]) }}">{{ __('sales::ui.common.view') }}</a></td>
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
