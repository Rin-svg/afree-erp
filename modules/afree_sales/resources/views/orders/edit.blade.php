@extends('layouts.app')

@section('title', __('sales::ui.orders.edit.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.orders.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-order-edit-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ $order->number }}</p>
                <h1 id="sales-order-edit-title">{{ __('sales::ui.orders.edit.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.orders.edit.description') }}</p>
            </header>

            @include('sales::orders._form', [
                'action' => route('sales.orders.update', ['order' => $order->id]),
                'method' => 'PATCH',
                'submitLabel' => __('sales::ui.orders.edit.submit'),
                'cancelUrl' => route('sales.orders.show', ['order' => $order->id]),
                'cancelLabel' => __('sales::ui.orders.edit.cancel'),
                'order' => $order,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
