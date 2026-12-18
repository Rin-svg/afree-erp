@extends('layouts.app')
@use('Afree\Catalog\Http\Web\CatalogFormatter')

@section('title', $product->name.' | Afree-ERP')
@section('breadcrumb', $product->name)

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    @php($isActive = $product->status === 'active')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div class="catalog-breadcrumb">
                <a href="{{ route('catalog.products.index') }}">{{ __('catalog::ui.products.title') }}</a>
                <span aria-hidden="true">/</span>
                <h1>{{ $product->name }}</h1>
            </div>
            <div class="catalog-actions">
                @if ($abilities['update'] && $isActive)
                    <a class="button button-primary" href="{{ route('catalog.products.edit', ['product' => $product->id]) }}">{{ __('catalog::ui.show.edit') }}</a>
                @endif
                <a class="button" href="{{ route('catalog.compare', ['ids' => [$product->id]]) }}">{{ __('catalog::ui.show.compare') }}</a>
                @if ($abilities['archive'] && $isActive)
                    <form method="post" action="{{ route('catalog.products.archive', ['product' => $product->id]) }}" onsubmit="return confirm('{{ __('catalog::ui.show.archive_confirm') }}')">
                        @csrf
                        <button class="button" type="submit">{{ __('catalog::ui.show.archive') }}</button>
                    </form>
                @endif
            </div>
        </header>

        @include('catalog::_tabs', ['activeTab' => 'products'])

        @if ($stockAvailable)
            <nav class="catalog-tabs" aria-label="Sections du produit">
                <a href="#fiche" class="catalog-tab">Fiche produit</a>
                <a href="#stock" class="catalog-tab">Stock</a>
            </nav>
        @endif

        <div class="catalog-detail">
            <main class="catalog-detail-main">
                <div class="catalog-statusbar" aria-label="{{ __('catalog::ui.products.status') }}">
                    <span @class(['is-current' => $isActive])>{{ __('catalog::ui.status.active') }}</span>
                    <span @class(['is-current' => ! $isActive])>{{ __('catalog::ui.status.archived') }}</span>
                </div>

                <section class="catalog-sheet" id="fiche">
                    <div class="catalog-sheet-head">
                        <div>
                            <p class="catalog-eyebrow">{{ $product->sku }}</p>
                            <p class="catalog-product-name">{{ $product->name }}</p>
                            <span class="catalog-badge catalog-badge-{{ $product->type }}">{{ __('catalog::ui.type.'.$product->type) }}</span>
                            @if ($parentProduct !== null)
                                <p class="field-hint">{{ __('catalog::ui.show.variant_of') }} <a class="catalog-link" href="{{ route('catalog.products.show', ['product' => $parentProduct->id]) }}">{{ $parentProduct->name }}</a></p>
                            @endif
                        </div>
                        <span class="catalog-card-mark catalog-card-mark-large" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                    </div>

                    <dl class="catalog-details">
                        <div><dt>{{ __('catalog::ui.form.sale_price') }}</dt><dd>{{ CatalogFormatter::money((string) $product->sale_price, $product->currency) }}</dd></div>
                        <div><dt>{{ __('catalog::ui.show.price_including_tax') }}</dt><dd>{{ CatalogFormatter::money($salePriceIncludingTax, $product->currency) }}</dd></div>
                        <div><dt>{{ __('catalog::ui.form.cost_price') }}</dt><dd>{{ CatalogFormatter::money((string) $product->cost_price, $product->currency) }}</dd></div>
                        <div><dt>{{ __('catalog::ui.show.margin') }}</dt><dd>{{ CatalogFormatter::money($margin, $product->currency) }}</dd></div>
                        <div><dt>{{ __('catalog::ui.form.tax_rate') }}</dt><dd>{{ $product->taxRate->name }}</dd></div>
                        <div><dt>{{ __('catalog::ui.form.unit') }}</dt><dd>{{ $product->unit->name }}</dd></div>
                        <div><dt>{{ __('catalog::ui.form.category') }}</dt><dd>{{ $product->category?->name ?? '—' }}</dd></div>
                        <div><dt>{{ __('catalog::ui.form.barcode') }}</dt><dd>{{ $product->barcode ?? '—' }}</dd></div>
                        @if ($resolvedPrice !== null && $resolvedPrice->source !== 'product')
                            <div><dt>{{ __('catalog::ui.show.price_today') }}</dt><dd><strong>{{ CatalogFormatter::money($resolvedPrice->unitPrice, $resolvedPrice->currency) }}</strong> · {{ __('catalog::ui.source.'.$resolvedPrice->source) }}</dd></div>
                        @endif
                    </dl>

                    @if ($product->characteristicList() !== [])
                        <h2 class="catalog-section-title">{{ __('catalog::ui.form.characteristics') }}</h2>
                        <dl class="catalog-details">
                            @foreach ($product->characteristicList() as $characteristicName => $characteristicValue)
                                <div><dt>{{ $characteristicName }}</dt><dd>{{ $characteristicValue }}</dd></div>
                            @endforeach
                        </dl>
                    @endif

                    @if ($product->description)
                        <h2 class="catalog-section-title">{{ __('catalog::ui.form.description') }}</h2>
                        <p class="catalog-text">{{ $product->description }}</p>
                    @endif
                </section>

                @if ($stockAvailable)
                    <section class="catalog-sheet" id="stock">
                        <h2 class="catalog-section-title">Stock</h2>
                        @if ($stockLevels === [])
                            <p class="field-hint">Aucun niveau de stock enregistré pour ce produit.</p>
                        @else
                            <dl class="catalog-details">
                                @foreach ($stockLevels as $level)
                                    @php($warehouseLabel = $level->warehouseName !== null ? ($level->warehouseCode !== null ? $level->warehouseCode.' — ' : '').$level->warehouseName : substr($level->warehouseId, 0, 8))
                                    <div>
                                        <dt>Entrepôt {{ $warehouseLabel }}</dt>
                                        <dd>Disponible : {{ $level->availableQuantity() }} · Physique : {{ $level->quantityOnHand }} · Réservé : {{ $level->quantityReserved }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        <p class="field-hint"><a class="catalog-link" href="{{ url('/inventory/forecast') }}">Voir le stock prévisionnel</a></p>
                    </section>
                @endif

                @if ($variants->isNotEmpty())
                    <section class="catalog-sheet">
                        <h2 class="catalog-section-title">{{ __('catalog::ui.show.variants') }}</h2>
                        <ul class="catalog-plain-list">
                            @foreach ($variants as $variant)
                                <li><a class="catalog-link" href="{{ route('catalog.products.show', ['product' => $variant->id]) }}">{{ $variant->name }}</a> · {{ $variant->sku }} · {{ CatalogFormatter::money((string) $variant->sale_price, $variant->currency) }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($promotions->isNotEmpty())
                    <section class="catalog-sheet">
                        <h2 class="catalog-section-title">{{ __('catalog::ui.show.promotions') }}</h2>
                        <ul class="catalog-plain-list">
                            @foreach ($promotions as $promotion)
                                <li><strong>-{{ CatalogFormatter::percent((string) $promotion->discount_percent) }}</strong> · {{ $promotion->name }} · {{ $promotion->starts_on }} → {{ $promotion->ends_on }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </main>

            @if ($abilities['history'])
                <aside class="catalog-history" aria-labelledby="catalog-history-title">
                    <h2 id="catalog-history-title">{{ __('catalog::ui.show.history') }}</h2>
                    @forelse ($history as $historyEntry)
                        <article class="catalog-history-entry catalog-history-{{ $historyEntry->action }}">
                            <strong>{{ __('catalog::ui.history.'.$historyEntry->action) }}</strong>
                            @foreach ($historyEntry->fieldChanges as $fieldChange)
                                <p>{{ __('catalog::ui.field.'.$fieldChange->fieldName) }} : {{ CatalogFormatter::historyValue($fieldChange->fieldName, $fieldChange->oldValue) }} → {{ CatalogFormatter::historyValue($fieldChange->fieldName, $fieldChange->newValue) }}</p>
                            @endforeach
                            <time datetime="{{ $historyEntry->occurredAt->format(DATE_ATOM) }}">{{ $historyEntry->occurredAt->format('d/m/Y H:i') }}</time>
                        </article>
                    @empty
                        <p class="field-hint">{{ __('catalog::ui.show.history_empty') }}</p>
                    @endforelse
                </aside>
            @endif
        </div>
    </div>
@endsection
