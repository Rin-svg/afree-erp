@extends('layouts.app')
@use('Afree\Catalog\Http\Web\CatalogFormatter')

@section('title', __('catalog::ui.products.title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.products.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div class="catalog-toolbar-title">
                @if ($abilities['create'])
                    <a class="button button-primary" href="{{ route('catalog.products.create') }}">{{ __('catalog::ui.products.new') }}</a>
                @endif
                <div>
                    <p class="catalog-eyebrow">{{ __('catalog::ui.eyebrow') }}</p>
                    <h1>{{ __('catalog::ui.products.title') }}</h1>
                </div>
            </div>

            <form class="catalog-search" method="get" action="{{ route('catalog.products.index') }}" role="search">
                <input type="hidden" name="view" value="{{ $displayMode }}">
                <label class="visually-hidden" for="catalog-search-input">{{ __('catalog::ui.products.search') }}</label>
                <input id="catalog-search-input" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('catalog::ui.products.search_placeholder') }}">
                <label class="visually-hidden" for="catalog-filter-type">{{ __('catalog::ui.form.type') }}</label>
                <select id="catalog-filter-type" name="type">
                    <option value="">{{ __('catalog::ui.products.all_types') }}</option>
                    @foreach (\Afree\Catalog\Domain\ProductType::values() as $productType)
                        <option value="{{ $productType }}" @selected($filters['type'] === $productType)>{{ __('catalog::ui.type.'.$productType) }}</option>
                    @endforeach
                </select>
                <label class="visually-hidden" for="catalog-filter-category">{{ __('catalog::ui.form.category') }}</label>
                <select id="catalog-filter-category" name="category_id">
                    <option value="">{{ __('catalog::ui.products.all_categories') }}</option>
                    @foreach ($categories as $categoryItem)
                        <option value="{{ $categoryItem['category']->id }}" @selected($filters['category_id'] === $categoryItem['category']->id)>{{ $categoryItem['path'] }}</option>
                    @endforeach
                </select>
                <label class="visually-hidden" for="catalog-filter-status">{{ __('catalog::ui.products.status') }}</label>
                <select id="catalog-filter-status" name="status">
                    @foreach (\Afree\Catalog\Domain\ProductStatus::values() as $productStatus)
                        <option value="{{ $productStatus }}" @selected($filters['status'] === $productStatus)>{{ __('catalog::ui.status.'.$productStatus) }}</option>
                    @endforeach
                </select>
                <button class="button" type="submit">{{ __('catalog::ui.products.apply') }}</button>
            </form>

            <div class="catalog-view-switch" role="group" aria-label="{{ __('catalog::ui.products.display') }}">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" @class(['is-active' => $displayMode === 'list']) aria-label="{{ __('catalog::ui.products.list_view') }}" @if ($displayMode === 'list') aria-current="true" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'kanban']) }}" @class(['is-active' => $displayMode === 'kanban']) aria-label="{{ __('catalog::ui.products.kanban_view') }}" @if ($displayMode === 'kanban') aria-current="true" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>
                </a>
            </div>
        </header>

        @include('catalog::_tabs', ['activeTab' => 'products'])

        @if ($products->isEmpty())
            <div class="catalog-empty">
                <strong>{{ __('catalog::ui.products.empty') }}</strong>
                <p>{{ __('catalog::ui.products.empty_hint') }}</p>
                @if ($abilities['create'])
                    <a class="button button-primary" href="{{ route('catalog.products.create') }}">{{ __('catalog::ui.products.new') }}</a>
                @endif
            </div>
        @elseif ($displayMode === 'kanban')
            <div class="catalog-kanban">
                @foreach ($products as $product)
                    <a class="catalog-card" href="{{ route('catalog.products.show', ['product' => $product->id]) }}">
                        <span class="catalog-card-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                        <span class="catalog-card-body">
                            <strong>{{ $product->name }}</strong>
                            <span>{{ $product->sku }} · {{ $product->unit->name }}</span>
                            <span class="catalog-card-price">{{ CatalogFormatter::money((string) $product->sale_price, $product->currency) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
            @include('catalog::_pagination', ['paginator' => $products])
        @else
            <div class="catalog-panel table-scroll">
                <table class="catalog-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('catalog::ui.form.sku') }}</th>
                            <th scope="col">{{ __('catalog::ui.form.name') }}</th>
                            <th scope="col">{{ __('catalog::ui.form.type') }}</th>
                            <th scope="col">{{ __('catalog::ui.form.category') }}</th>
                            <th scope="col">{{ __('catalog::ui.form.unit') }}</th>
                            <th scope="col" class="catalog-number">{{ __('catalog::ui.form.sale_price') }}</th>
                            <th scope="col" class="catalog-number">{{ __('catalog::ui.form.tax_rate') }}</th>
                            <th scope="col">{{ __('catalog::ui.products.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="catalog-code">{{ $product->sku }}</td>
                                <td><a class="catalog-link" href="{{ route('catalog.products.show', ['product' => $product->id]) }}">{{ $product->name }}</a></td>
                                <td><span class="catalog-badge catalog-badge-{{ $product->type }}">{{ __('catalog::ui.type.'.$product->type) }}</span></td>
                                <td>{{ $product->category?->name ?? '—' }}</td>
                                <td>{{ $product->unit->name }}</td>
                                <td class="catalog-number">{{ CatalogFormatter::money((string) $product->sale_price, $product->currency) }}</td>
                                <td class="catalog-number">{{ CatalogFormatter::percent((string) $product->taxRate->rate) }}</td>
                                <td><span class="catalog-status catalog-status-{{ $product->status }}">{{ __('catalog::ui.status.'.$product->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('catalog::_pagination', ['paginator' => $products])
        @endif
    </div>
@endsection
