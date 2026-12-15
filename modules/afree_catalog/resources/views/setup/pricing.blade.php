@extends('layouts.app')
@use('Afree\Catalog\Http\Web\CatalogFormatter')

@section('title', __('catalog::ui.pricing.title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.pricing.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div>
                <p class="catalog-eyebrow">{{ __('catalog::ui.eyebrow') }}</p>
                <h1>{{ __('catalog::ui.pricing.title') }}</h1>
                <p class="page-description">{{ __('catalog::ui.pricing.description') }}</p>
            </div>
        </header>

        @include('catalog::_tabs', ['activeTab' => 'pricing'])

        <section class="catalog-sheet">
            <h2 class="catalog-section-title">{{ __('catalog::ui.pricing.promotions') }}</h2>
            @if ($promotions->isEmpty())
                <p class="field-hint">{{ __('catalog::ui.pricing.no_promotion') }}</p>
            @else
                <div class="table-scroll">
                    <table class="catalog-table">
                        <thead><tr>
                            <th scope="col">{{ __('catalog::ui.pricing.name') }}</th>
                            <th scope="col">{{ __('catalog::ui.pricing.target') }}</th>
                            <th scope="col" class="catalog-number">{{ __('catalog::ui.pricing.discount') }}</th>
                            <th scope="col">{{ __('catalog::ui.pricing.period') }}</th>
                            <th scope="col">{{ __('catalog::ui.products.status') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('catalog::ui.pricing.actions') }}</span></th>
                        </tr></thead>
                        <tbody>
                            @foreach ($promotions as $promotion)
                                @php($isRunning = $promotion->is_active && $promotion->starts_on <= $today && $promotion->ends_on >= $today)
                                <tr>
                                    <td>{{ $promotion->name }}</td>
                                    <td>{{ $promotion->product_id !== null ? ($productNamesById[$promotion->product_id] ?? '—') : collect($categories)->firstWhere('category.id', $promotion->category_id)['path'] ?? '—' }}</td>
                                    <td class="catalog-number">-{{ CatalogFormatter::percent((string) $promotion->discount_percent) }}</td>
                                    <td>{{ $promotion->starts_on }} → {{ $promotion->ends_on }}</td>
                                    <td><span class="catalog-status {{ $isRunning ? 'catalog-status-active' : 'catalog-status-archived' }}">{{ $isRunning ? __('catalog::ui.pricing.running') : ($promotion->is_active ? __('catalog::ui.pricing.planned') : __('catalog::ui.pricing.stopped')) }}</span></td>
                                    <td>
                                        @if ($abilities['prices'] && $promotion->is_active)
                                            <form method="post" action="{{ route('catalog.pricing.promotions.stop', ['promotion' => $promotion->id]) }}">
                                                @csrf
                                                <button class="catalog-link-button" type="submit">{{ __('catalog::ui.pricing.stop') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($abilities['prices'])
                <form class="catalog-form catalog-inline-form" method="post" action="{{ route('catalog.pricing.promotions.store') }}">
                    @csrf
                    <div class="form-field"><label for="promotion-name">{{ __('catalog::ui.pricing.name') }}</label><input id="promotion-name" name="name" type="text" maxlength="128" required value="{{ old('name') }}" placeholder="{{ __('catalog::ui.pricing.promotion_placeholder') }}"></div>
                    <div class="form-field"><label for="promotion-product">{{ __('catalog::ui.pricing.product') }}</label>
                        <select id="promotion-product" name="product_id"><option value="">—</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></div>
                    <div class="form-field"><label for="promotion-category">{{ __('catalog::ui.pricing.or_category') }}</label>
                        <select id="promotion-category" name="category_id"><option value="">—</option>@foreach ($categories as $categoryItem)<option value="{{ $categoryItem['category']->id }}">{{ $categoryItem['path'] }}</option>@endforeach</select></div>
                    <div class="form-field"><label for="promotion-discount">{{ __('catalog::ui.pricing.discount') }}</label><input id="promotion-discount" name="discount_percent" type="text" inputmode="decimal" required placeholder="10"></div>
                    <div class="form-field"><label for="promotion-start">{{ __('catalog::ui.pricing.starts_on') }}</label><input id="promotion-start" name="starts_on" type="date" required value="{{ old('starts_on', $today) }}"></div>
                    <div class="form-field"><label for="promotion-end">{{ __('catalog::ui.pricing.ends_on') }}</label><input id="promotion-end" name="ends_on" type="date" required value="{{ old('ends_on') }}"></div>
                    @foreach (['name', 'product_id', 'discount_percent', 'starts_on', 'ends_on'] as $promotionField)
                        @error($promotionField) <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    @endforeach
                    <div class="form-actions"><button class="button button-primary" type="submit">{{ __('catalog::ui.pricing.add_promotion') }}</button></div>
                </form>
            @endif
        </section>

        <section class="catalog-sheet">
            <h2 class="catalog-section-title">{{ __('catalog::ui.pricing.price_lists') }}</h2>
            @forelse ($priceLists as $priceList)
                <article class="catalog-price-list">
                    <header>
                        <strong>{{ $priceList->name }}</strong>
                        <span class="field-hint">{{ $priceList->currency }} · {{ $priceList->customer_id !== null ? __('catalog::ui.pricing.customer_list') : __('catalog::ui.pricing.generic_list') }} @if ($priceList->valid_from || $priceList->valid_until) · {{ $priceList->valid_from ?? '…' }} → {{ $priceList->valid_until ?? '…' }} @endif</span>
                    </header>
                    @if ($priceList->items->isNotEmpty())
                        <ul class="catalog-plain-list">
                            @foreach ($priceList->items as $priceListItem)
                                <li>{{ $priceListItem->product->name }} · {{ __('catalog::ui.pricing.from_quantity', ['quantity' => rtrim(rtrim((string) $priceListItem->minimum_quantity, '0'), '.')]) }} · <strong>{{ CatalogFormatter::money((string) $priceListItem->unit_price, $priceList->currency) }}</strong></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($abilities['prices'])
                        <form class="catalog-inline-form" method="post" action="{{ route('catalog.pricing.items.store', ['priceList' => $priceList->id]) }}">
                            @csrf
                            <div class="form-field"><label for="item-product-{{ $priceList->id }}">{{ __('catalog::ui.pricing.product') }}</label>
                                <select id="item-product-{{ $priceList->id }}" name="product_id" required>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></div>
                            <div class="form-field"><label for="item-quantity-{{ $priceList->id }}">{{ __('catalog::ui.pricing.minimum_quantity') }}</label><input id="item-quantity-{{ $priceList->id }}" name="minimum_quantity" type="text" inputmode="decimal" value="1"></div>
                            <div class="form-field"><label for="item-price-{{ $priceList->id }}">{{ __('catalog::ui.pricing.unit_price') }}</label><input id="item-price-{{ $priceList->id }}" name="unit_price" type="text" inputmode="decimal" required></div>
                            <div class="form-actions"><button class="button" type="submit">{{ __('catalog::ui.pricing.add_price') }}</button></div>
                        </form>
                    @endif
                </article>
            @empty
                <p class="field-hint">{{ __('catalog::ui.pricing.no_price_list') }}</p>
            @endforelse

            @if ($abilities['prices'])
                <form class="catalog-form catalog-inline-form" method="post" action="{{ route('catalog.pricing.price-lists.store') }}">
                    @csrf
                    <div class="form-field"><label for="price-list-name">{{ __('catalog::ui.pricing.name') }}</label><input id="price-list-name" name="name" type="text" maxlength="128" required placeholder="{{ __('catalog::ui.pricing.price_list_placeholder') }}"></div>
                    <div class="form-field"><label for="price-list-currency">{{ __('catalog::ui.form.currency') }}</label><input id="price-list-currency" name="currency" type="text" maxlength="3" value="XAF"></div>
                    <div class="form-field"><label for="price-list-customer">{{ __('catalog::ui.pricing.customer_id') }}</label><input id="price-list-customer" name="customer_id" type="text" maxlength="36" placeholder="{{ __('catalog::ui.pricing.customer_id_hint') }}"></div>
                    <div class="form-field"><label for="price-list-from">{{ __('catalog::ui.pricing.starts_on') }}</label><input id="price-list-from" name="valid_from" type="date"></div>
                    <div class="form-field"><label for="price-list-until">{{ __('catalog::ui.pricing.ends_on') }}</label><input id="price-list-until" name="valid_until" type="date"></div>
                    @foreach (['customer_id', 'valid_until'] as $priceListField)
                        @error($priceListField) <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    @endforeach
                    <div class="form-actions"><button class="button button-primary" type="submit">{{ __('catalog::ui.pricing.add_price_list') }}</button></div>
                </form>
            @endif
        </section>
    </div>
@endsection
