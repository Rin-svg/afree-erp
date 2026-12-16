@extends('layouts.app')

@section('title', __('billing::ui.orders.index.title').' | Afree-ERP')
@section('breadcrumb', __('billing::ui.orders.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-orders-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ __('billing::ui.eyebrow') }}</p>
                <h1 id="billing-orders-title">{{ __('billing::ui.orders.index.heading') }}</h1>
                <p class="page-description">{{ __('billing::ui.orders.index.description') }}</p>
                <div class="billing-actions">
                    @if ($abilities['orders_create'])
                        <a class="button button-primary" href="{{ route('billing.orders.create') }}">{{ __('billing::ui.orders.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('billing::billing._nav', ['current' => 'orders'])

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="billing-panel" aria-labelledby="billing-orders-filters-title">
                <h2 id="billing-orders-filters-title">{{ __('billing::ui.orders.index.filters_title') }}</h2>
                <form class="billing-filters" method="get" action="{{ route('billing.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('billing::ui.orders.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('billing::ui.orders.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-status">{{ __('billing::ui.orders.index.all_statuses') }}</label>
                        <select id="filter-status" name="status">
                            <option value="">{{ __('billing::ui.orders.index.all_statuses') }}</option>
                            @foreach (\Afree\Billing\Domain\BillingOrderStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('billing::ui.status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="billing-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('billing::ui.orders.index.apply') }}</button>
                        <a class="button" href="{{ route('billing.index') }}">{{ __('billing::ui.orders.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="billing-panel" aria-labelledby="billing-orders-list-title">
                <header class="billing-panel-heading">
                    <h2 id="billing-orders-list-title">{{ __('billing::ui.orders.index.list_title') }}</h2>
                    <span class="billing-count">{{ trans_choice('billing::ui.orders.index.count', $orders->total(), ['count' => $orders->total()]) }}</span>
                </header>

                @if ($orders->isEmpty())
                    <div class="billing-empty">
                        <strong>{{ __('billing::ui.orders.index.empty') }}</strong>
                        <p>{{ __('billing::ui.orders.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('billing::ui.receipts.number') }}</th>
                                    <th scope="col">{{ __('billing::ui.orders.show.supplier') }}</th>
                                    <th scope="col">{{ __('billing::ui.orders.form.expected_date') }}</th>
                                    <th scope="col">{{ __('billing::ui.orders.show.total') }}</th>
                                    <th scope="col">{{ __('billing::ui.orders.show.title') }}</th>
                                    <th scope="col">{{ __('billing::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td><a class="billing-link" href="{{ route('billing.orders.show', ['order' => $order->id]) }}">{{ $order->number }}</a></td>
                                        <td>@include('billing::billing._supplier', ['supplierId' => $order->supplier_id])</td>
                                        <td>{{ $order->expected_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display($order->money()->amount(), $order->currency) }}</td>
                                        <td><span class="billing-status billing-status-{{ $order->status }}">{{ __('billing::ui.status.'.$order->status) }}</span></td>
                                        <td>
                                            <div class="billing-row-actions">
                                                <a class="billing-link" href="{{ route('billing.orders.show', ['order' => $order->id]) }}">{{ __('billing::ui.common.view') }}</a>
                                                @if ($abilities['orders_update'] && $order->statusEnum()->isEditable())
                                                    <a class="billing-link" href="{{ route('billing.orders.edit', ['order' => $order->id]) }}">{{ __('billing::ui.common.edit') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('billing::billing._pagination', ['paginator' => $orders, 'label' => __('billing::ui.orders.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
