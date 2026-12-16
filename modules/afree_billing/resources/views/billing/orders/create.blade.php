@extends('layouts.app')

@section('title', __('billing::ui.orders.create.title').' | Afree-ERP')
@section('breadcrumb', __('billing::ui.orders.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-order-create-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ __('billing::ui.eyebrow') }}</p>
                <h1 id="billing-order-create-title">{{ __('billing::ui.orders.create.heading') }}</h1>
                <p class="page-description">{{ __('billing::ui.orders.create.description') }}</p>
            </header>

            @include('billing::billing.orders._form', [
                'action' => route('billing.orders.store'),
                'method' => 'POST',
                'submitLabel' => __('billing::ui.orders.create.submit'),
                'cancelUrl' => route('billing.index'),
                'cancelLabel' => __('billing::ui.orders.create.cancel'),
                'order' => $order,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
