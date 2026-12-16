@extends('layouts.app')

@section('title', __('sales::ui.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.title'))

@section('content')
    <section class="page-section" aria-labelledby="sales-title">
        <header class="page-heading">
            <h1 id="sales-title">{{ __('sales::ui.heading') }}</h1>
            <p class="page-description">{{ __('sales::ui.description') }}</p>
        </header>

        <h2>{{ __('sales::ui.quotes') }}</h2>
        @forelse ($quotes as $quote)
            <article class="stat-card">
                <strong>{{ $quote->number }} — {{ $quote->customer_name }}</strong>
                <p class="stat-note">{{ $quote->total }} {{ $quote->currency }} — {{ $quote->status }}</p>
            </article>
        @empty
            <p>{{ __('sales::ui.empty_quotes') }}</p>
        @endforelse

        <h2>{{ __('sales::ui.orders') }}</h2>
        @forelse ($orders as $order)
            <article class="stat-card">
                <strong>{{ $order->number }} — {{ $order->customer_name }}</strong>
                <p class="stat-note">{{ $order->total }} {{ $order->currency }} — {{ $order->status }}</p>
            </article>
        @empty
            <p>{{ __('sales::ui.empty_orders') }}</p>
        @endforelse
    </section>
@endsection
