@extends('layouts.app')

@section('title', __('catalog::ui.import.title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.import.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div>
                <p class="catalog-eyebrow">{{ __('catalog::ui.eyebrow') }}</p>
                <h1>{{ __('catalog::ui.import.title') }}</h1>
                <p class="page-description">{{ __('catalog::ui.import.description') }}</p>
            </div>
        </header>

        @include('catalog::_tabs', ['activeTab' => 'import'])

        <section class="catalog-sheet">
            <form class="catalog-form" method="post" action="{{ route('catalog.import.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-field">
                    <label for="catalog-import-file">{{ __('catalog::ui.import.file') }}</label>
                    <input id="catalog-import-file" name="file" type="file" accept=".csv,text/csv" required>
                    <p class="field-hint">{{ __('catalog::ui.import.hint') }}</p>
                    @error('file') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <pre class="catalog-code-block">sku;name;type;unit;tax;sale_price;cost_price;category;barcode
RIZ-25;Riz 25 kg;storable;SAC;TVA1925;30.00;22.00;Alimentation;
SRV-LIV;Livraison;service;H;TVA1925;5.00;;Services;</pre>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('catalog::ui.import.submit') }}</button>
                </div>
            </form>
        </section>

        @if ($report !== null)
            <section class="catalog-sheet" aria-live="polite">
                <h2 class="catalog-section-title">{{ __('catalog::ui.import.report') }}</h2>
                <p><strong>{{ $report['imported'] }}</strong> {{ __('catalog::ui.import.imported') }} · <strong>{{ $report['rejected'] }}</strong> {{ __('catalog::ui.import.rejected') }}</p>
                @if ($report['errors'] !== [])
                    <div class="table-scroll">
                        <table class="catalog-table">
                            <thead><tr><th scope="col">{{ __('catalog::ui.import.line') }}</th><th scope="col">{{ __('catalog::ui.import.problem') }}</th></tr></thead>
                            <tbody>
                                @foreach ($report['errors'] as $importError)
                                    <tr><td>{{ $importError['line'] }}</td><td>{{ $importError['message'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
