@extends('layouts.app')
@use('Afree\Catalog\Http\Web\CatalogFormatter')

@section('title', __('catalog::ui.compare.title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.compare.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div>
                <p class="catalog-eyebrow">{{ __('catalog::ui.eyebrow') }}</p>
                <h1>{{ __('catalog::ui.compare.title') }}</h1>
                <p class="page-description">{{ __('catalog::ui.compare.description') }}</p>
            </div>
        </header>

        @include('catalog::_tabs', ['activeTab' => 'compare'])

        <form class="catalog-sheet catalog-compare-picker" method="get" action="{{ route('catalog.compare') }}">
            @for ($slotNumber = 0; $slotNumber < 4; $slotNumber++)
                <div class="form-field">
                    <label for="compare-slot-{{ $slotNumber }}">{{ __('catalog::ui.compare.product', ['number' => $slotNumber + 1]) }}</label>
                    <select id="compare-slot-{{ $slotNumber }}" name="ids[]">
                        <option value="">—</option>
                        @foreach ($selectableProducts as $selectableProduct)
                            <option value="{{ $selectableProduct->id }}" @selected(($selectedProductIds[$slotNumber] ?? null) === $selectableProduct->id)>{{ $selectableProduct->name }} ({{ $selectableProduct->sku }})</option>
                        @endforeach
                    </select>
                </div>
            @endfor
            <div class="form-actions"><button class="button button-primary" type="submit">{{ __('catalog::ui.compare.submit') }}</button></div>
        </form>

        @if ($comparisonError !== null)
            <p class="notice notice-error" role="alert">{{ $comparisonError }}</p>
        @endif

        @if ($comparison !== null)
            <div class="catalog-panel table-scroll">
                <table class="catalog-table catalog-compare-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('catalog::ui.compare.criterion') }}</th>
                            @foreach ($comparison['products'] as $comparedProduct)
                                <th scope="col"><a class="catalog-link" href="{{ route('catalog.products.show', ['product' => $comparedProduct['id']]) }}">{{ $comparedProduct['name'] }}</a></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr><th scope="row">{{ __('catalog::ui.form.sku') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ $comparedProduct['sku'] }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.form.type') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ __('catalog::ui.type.'.$comparedProduct['type']) }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.form.category') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ $comparedProduct['category'] ?? '—' }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.form.unit') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ $comparedProduct['unit'] }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.form.sale_price') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ CatalogFormatter::money($comparedProduct['sale_price'], $comparedProduct['currency']) }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.show.price_including_tax') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ CatalogFormatter::money($comparedProduct['sale_price_including_tax'], $comparedProduct['currency']) }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.show.margin') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ CatalogFormatter::money($comparedProduct['margin'], $comparedProduct['currency']) }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('catalog::ui.form.tax_rate') }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ CatalogFormatter::percent($comparedProduct['tax_rate']) }}</td>@endforeach</tr>
                        @foreach ($comparison['characteristic_names'] as $characteristicName)
                            <tr><th scope="row">{{ $characteristicName }}</th>@foreach ($comparison['products'] as $comparedProduct)<td>{{ $comparedProduct['characteristics'][$characteristicName] ?? '—' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
