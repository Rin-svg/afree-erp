@extends('layouts.app')

@section('title', $delivery->number.' | Afree-ERP')
@section('breadcrumb', __('sales::ui.deliveries.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-delivery-show-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.deliveries.show.title') }}</p>
                <h1 id="sales-delivery-show-title">{{ $delivery->number }}</h1>
                <p class="sales-subtitle">
                    <span class="sales-status sales-status-delivered">{{ __('sales::ui.order_status.'.$order->status) }}</span>
                    <span>{{ __('sales::ui.deliveries.show.order') }} : <a class="sales-link" href="{{ route('sales.orders.show', ['order' => $order->id]) }}">{{ $order->number }}</a></span>
                </p>
                <div class="sales-actions">
                    <a class="button" href="{{ route('sales.orders.show', ['order' => $order->id]) }}">{{ __('sales::ui.deliveries.show.back_order') }}</a>
                </div>
            </header>

            @include('sales::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="sales-panel" aria-labelledby="sales-delivery-information-title">
                <h2 id="sales-delivery-information-title">{{ __('sales::ui.deliveries.show.information') }}</h2>
                <dl class="sales-details">
                    <div><dt>{{ __('sales::ui.deliveries.show.order') }}</dt><dd>{{ $order->number }} — {{ $order->customer_name }}</dd></div>
                    <div><dt>{{ __('sales::ui.deliveries.show.delivered_at') }}</dt><dd>{{ $delivery->delivered_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('sales::ui.deliveries.show.created_at') }}</dt><dd>{{ $delivery->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('sales::ui.deliveries.show.note') }}</dt><dd class="sales-prewrap">{{ $delivery->note ?? __('sales::ui.common.not_provided') }}</dd></div>
                </dl>
            </section>

            <section class="sales-panel" aria-labelledby="sales-delivery-lines-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-delivery-lines-title">{{ __('sales::ui.deliveries.show.lines') }}</h2>
                    <span class="sales-count">{{ trans_choice('sales::ui.quote_lines.count', $lines->count(), ['count' => $lines->count()]) }}</span>
                </header>

                @if ($lines->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.quote_lines.empty') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('sales::ui.order_lines.sku') }}</th>
                                    <th scope="col">{{ __('sales::ui.deliveries.show.line_name') }}</th>
                                    <th scope="col">{{ __('sales::ui.deliveries.show.quantity') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lines as $line)
                                    @php($orderLine = $orderLines->get($line->order_line_id))
                                    <tr>
                                        <td>{{ $orderLine?->sku ?? '—' }}</td>
                                        <td>{{ $orderLine?->name ?? '—' }}</td>
                                        <td>{{ $line->quantity }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('sales.orders.show', ['order' => $order->id]) }}">← {{ __('sales::ui.deliveries.show.back_order') }}</a></p>
    </div>
@endsection
