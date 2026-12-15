@extends('layouts.app')

@section('title', __('purchase::ui.orders.create.title').' | Afree-ERP')
@section('breadcrumb', __('purchase::ui.orders.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/purchase.css') }}">
@endsection

@section('content')
    <div class="purchase-page">
        <section class="page-section" aria-labelledby="purchase-order-create-title">
            <header class="page-heading">
                <p class="purchase-eyebrow">{{ __('purchase::ui.eyebrow') }}</p>
                <h1 id="purchase-order-create-title">{{ __('purchase::ui.orders.create.heading') }}</h1>
                <p class="page-description">{{ __('purchase::ui.orders.create.description') }}</p>
            </header>

            @include('purchase::purchase.orders._form', [
                'action' => route('purchase.orders.store'),
                'method' => 'POST',
                'submitLabel' => __('purchase::ui.orders.create.submit'),
                'cancelUrl' => route('purchase.index'),
                'cancelLabel' => __('purchase::ui.orders.create.cancel'),
                'order' => $order,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
