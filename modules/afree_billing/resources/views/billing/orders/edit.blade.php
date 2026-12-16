@extends('layouts.app')

@section('title', __('billing::ui.orders.edit.title').' | Afree-ERP')
@section('breadcrumb', __('billing::ui.orders.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-order-edit-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ $order->number }}</p>
                <h1 id="billing-order-edit-title">{{ __('billing::ui.orders.edit.heading') }}</h1>
                <p class="page-description">{{ __('billing::ui.orders.edit.description') }}</p>
            </header>

            @include('billing::billing.orders._form', [
                'action' => route('billing.orders.update', ['order' => $order->id]),
                'method' => 'PATCH',
                'submitLabel' => __('billing::ui.orders.edit.submit'),
                'cancelUrl' => route('billing.orders.show', ['order' => $order->id]),
                'cancelLabel' => __('billing::ui.orders.edit.cancel'),
                'order' => $order,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
