@extends('layouts.app')
@use('Afree\Catalog\Http\Web\CatalogFormatter')

@section('title', __('catalog::ui.settings.title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.settings.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div>
                <p class="catalog-eyebrow">{{ __('catalog::ui.eyebrow') }}</p>
                <h1>{{ __('catalog::ui.settings.title') }}</h1>
                <p class="page-description">{{ __('catalog::ui.settings.description') }}</p>
            </div>
            @if ($abilities['references'] && ($units->isEmpty() || $taxRates->isEmpty()))
                <form method="post" action="{{ route('catalog.settings.defaults') }}">
                    @csrf
                    <button class="button button-primary" type="submit">{{ __('catalog::ui.settings.install_defaults') }}</button>
                </form>
            @endif
        </header>

        @include('catalog::_tabs', ['activeTab' => 'settings'])

        <div class="catalog-columns">
            <section class="catalog-sheet">
                <h2 class="catalog-section-title">{{ __('catalog::ui.settings.units') }}</h2>
                <ul class="catalog-plain-list">
                    @forelse ($units as $unit)
                        <li><span class="catalog-code">{{ $unit->code }}</span> · {{ $unit->name }} @if ($unit->symbol) ({{ $unit->symbol }}) @endif</li>
                    @empty
                        <li class="field-hint">{{ __('catalog::ui.settings.no_unit') }}</li>
                    @endforelse
                </ul>
                @if ($abilities['references'])
                    <form class="catalog-inline-form" method="post" action="{{ route('catalog.settings.units.store') }}">
                        @csrf
                        <div class="form-field"><label for="unit-code">{{ __('catalog::ui.settings.code') }}</label><input id="unit-code" name="code" type="text" maxlength="16" required></div>
                        <div class="form-field"><label for="unit-name">{{ __('catalog::ui.settings.name') }}</label><input id="unit-name" name="name" type="text" maxlength="64" required></div>
                        <div class="form-field"><label for="unit-symbol">{{ __('catalog::ui.settings.symbol') }}</label><input id="unit-symbol" name="symbol" type="text" maxlength="16"></div>
                        <div class="form-field"><label for="unit-decimals">{{ __('catalog::ui.settings.decimals') }}</label><input id="unit-decimals" name="decimals" type="number" min="0" max="3" value="0"></div>
                        @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        <div class="form-actions"><button class="button" type="submit">{{ __('catalog::ui.settings.add_unit') }}</button></div>
                    </form>
                @endif
            </section>

            <section class="catalog-sheet">
                <h2 class="catalog-section-title">{{ __('catalog::ui.settings.tax_rates') }}</h2>
                <ul class="catalog-plain-list">
                    @forelse ($taxRates as $taxRate)
                        <li><span class="catalog-code">{{ $taxRate->code }}</span> · {{ $taxRate->name }} · {{ CatalogFormatter::percent((string) $taxRate->rate) }} @if ($taxRate->is_default) <span class="catalog-badge">{{ __('catalog::ui.settings.default') }}</span> @endif</li>
                    @empty
                        <li class="field-hint">{{ __('catalog::ui.settings.no_tax_rate') }}</li>
                    @endforelse
                </ul>
                @if ($abilities['references'])
                    <form class="catalog-inline-form" method="post" action="{{ route('catalog.settings.tax-rates.store') }}">
                        @csrf
                        <div class="form-field"><label for="tax-code">{{ __('catalog::ui.settings.code') }}</label><input id="tax-code" name="code" type="text" maxlength="16" required></div>
                        <div class="form-field"><label for="tax-name">{{ __('catalog::ui.settings.name') }}</label><input id="tax-name" name="name" type="text" maxlength="64" required></div>
                        <div class="form-field"><label for="tax-rate">{{ __('catalog::ui.settings.rate') }}</label><input id="tax-rate" name="rate" type="text" inputmode="decimal" required placeholder="19,25"></div>
                        <label class="catalog-check"><input type="checkbox" name="is_default" value="1"> {{ __('catalog::ui.settings.default') }}</label>
                        @error('rate') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        <div class="form-actions"><button class="button" type="submit">{{ __('catalog::ui.settings.add_tax_rate') }}</button></div>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
