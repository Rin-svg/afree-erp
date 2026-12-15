@extends('layouts.app')

@section('title', $product->name.' | Afree-ERP')
@section('breadcrumb', $product->name)

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div class="catalog-breadcrumb">
                <a href="{{ route('catalog.products.index') }}">{{ __('catalog::ui.products.title') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('catalog.products.show', ['product' => $product->id]) }}">{{ $product->name }}</a>
                <span aria-hidden="true">/</span>
                <h1>{{ __('catalog::ui.products.edit_title') }}</h1>
            </div>
        </header>

        @include('catalog::products._form', [
            'action' => route('catalog.products.update', ['product' => $product->id]),
            'method' => 'PATCH',
            'submitLabel' => __('catalog::ui.form.save'),
            'cancelUrl' => route('catalog.products.show', ['product' => $product->id]),
        ])
    </div>
@endsection
