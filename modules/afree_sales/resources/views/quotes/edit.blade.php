@extends('layouts.app')

@section('title', __('sales::ui.quotes.edit.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.quotes.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-quote-edit-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ $quote->number }}</p>
                <h1 id="sales-quote-edit-title">{{ __('sales::ui.quotes.edit.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.quotes.edit.description') }}</p>
            </header>

            @include('sales::quotes._form', [
                'action' => route('sales.quotes.update', ['quote' => $quote->id]),
                'method' => 'PATCH',
                'submitLabel' => __('sales::ui.quotes.edit.submit'),
                'cancelUrl' => route('sales.quotes.show', ['quote' => $quote->id]),
                'cancelLabel' => __('sales::ui.quotes.edit.cancel'),
                'quote' => $quote,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
