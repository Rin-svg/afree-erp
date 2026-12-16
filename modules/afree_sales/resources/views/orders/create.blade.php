@extends('layouts.app')

@section('title', __('sales::ui.orders.create.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.orders.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-order-create-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.eyebrow') }}</p>
                <h1 id="sales-order-create-title">{{ __('sales::ui.orders.create.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.orders.create.description') }}</p>
            </header>

            @include('sales::orders._form', [
                'action' => route('sales.orders.store'),
                'method' => 'POST',
                'submitLabel' => __('sales::ui.orders.create.submit'),
                'cancelUrl' => route('sales.orders.index'),
                'cancelLabel' => __('sales::ui.orders.create.cancel'),
                'order' => $order,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
