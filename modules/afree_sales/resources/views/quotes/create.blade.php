@extends('layouts.app')

@section('title', __('sales::ui.quotes.create.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.quotes.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-quote-create-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.eyebrow') }}</p>
                <h1 id="sales-quote-create-title">{{ __('sales::ui.quotes.create.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.quotes.create.description') }}</p>
            </header>

            @include('sales::quotes._form', [
                'action' => route('sales.quotes.store'),
                'method' => 'POST',
                'submitLabel' => __('sales::ui.quotes.create.submit'),
                'cancelUrl' => route('sales.quotes.index'),
                'cancelLabel' => __('sales::ui.quotes.create.cancel'),
                'quote' => $quote,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
