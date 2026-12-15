@extends('layouts.app')

@section('title', __('purchase::ui.orders.edit.title').' | Afree-ERP')
@section('breadcrumb', __('purchase::ui.orders.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/purchase.css') }}">
@endsection

@section('content')
    <div class="purchase-page">
        <section class="page-section" aria-labelledby="purchase-order-edit-title">
            <header class="page-heading">
                <p class="purchase-eyebrow">{{ $order->number }}</p>
                <h1 id="purchase-order-edit-title">{{ __('purchase::ui.orders.edit.heading') }}</h1>
                <p class="page-description">{{ __('purchase::ui.orders.edit.description') }}</p>
            </header>

            @include('purchase::purchase.orders._form', [
                'action' => route('purchase.orders.update', ['order' => $order->id]),
                'method' => 'PATCH',
                'submitLabel' => __('purchase::ui.orders.edit.submit'),
                'cancelUrl' => route('purchase.orders.show', ['order' => $order->id]),
                'cancelLabel' => __('purchase::ui.orders.edit.cancel'),
                'order' => $order,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
