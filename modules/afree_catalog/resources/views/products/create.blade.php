@extends('layouts.app')

@section('title', __('catalog::ui.products.create_title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.products.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div class="catalog-breadcrumb">
                <a href="{{ route('catalog.products.index') }}">{{ __('catalog::ui.products.title') }}</a>
                <span aria-hidden="true">/</span>
                <h1>{{ __('catalog::ui.products.create_title') }}</h1>
            </div>
        </header>

        @if ($units->isEmpty() || $taxRates->isEmpty())
            <div class="catalog-empty">
                <strong>{{ __('catalog::ui.products.missing_references') }}</strong>
                <p>{{ __('catalog::ui.products.missing_references_hint') }}</p>
                <a class="button button-primary" href="{{ route('catalog.settings') }}">{{ __('catalog::ui.tabs.settings') }}</a>
            </div>
        @else
            @include('catalog::products._form', [
                'action' => route('catalog.products.store'),
                'method' => 'POST',
                'submitLabel' => __('catalog::ui.form.save'),
                'cancelUrl' => route('catalog.products.index'),
            ])
        @endif
    </div>
@endsection
