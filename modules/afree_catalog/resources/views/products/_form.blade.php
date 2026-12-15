@php
    $characteristicsText = collect(old('characteristics_text') !== null ? [] : ($product?->characteristicList() ?? []))
        ->map(static fn (string $value, string $name): string => $name.': '.$value)
        ->implode("\n");
@endphp
<form class="catalog-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <section class="catalog-sheet">
        <div class="catalog-sheet-head">
            <div class="form-field catalog-name-field">
                <label for="product-name">{{ __('catalog::ui.form.name') }}</label>
                <input id="product-name" name="name" type="text" maxlength="255" required value="{{ old('name', $product->name ?? '') }}" placeholder="{{ __('catalog::ui.form.name_placeholder') }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <fieldset class="catalog-radio-group">
                <legend>{{ __('catalog::ui.form.type') }}</legend>
                @foreach (\Afree\Catalog\Domain\ProductType::values() as $productType)
                    <label><input type="radio" name="type" value="{{ $productType }}" @checked(old('type', $product->type ?? 'storable') === $productType)> {{ __('catalog::ui.type.'.$productType) }}</label>
                @endforeach
                @error('type') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </fieldset>
        </div>

        <div class="catalog-form-grid">
            <div class="form-field">
                <label for="product-sku">{{ __('catalog::ui.form.sku') }}</label>
                <input id="product-sku" name="sku" type="text" maxlength="64" required value="{{ old('sku', $product->sku ?? '') }}" placeholder="RIZ-25" aria-invalid="{{ $errors->has('sku') ? 'true' : 'false' }}">
                @error('sku') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-sale-price">{{ __('catalog::ui.form.sale_price') }}</label>
                <input id="product-sale-price" name="sale_price" type="text" inputmode="decimal" required value="{{ old('sale_price', $product->sale_price ?? '') }}" placeholder="30,00" aria-invalid="{{ $errors->has('sale_price') ? 'true' : 'false' }}">
                @error('sale_price') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-barcode">{{ __('catalog::ui.form.barcode') }}</label>
                <input id="product-barcode" name="barcode" type="text" maxlength="64" value="{{ old('barcode', $product->barcode ?? '') }}">
                @error('barcode') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-cost-price">{{ __('catalog::ui.form.cost_price') }}</label>
                <input id="product-cost-price" name="cost_price" type="text" inputmode="decimal" value="{{ old('cost_price', $product->cost_price ?? '') }}" placeholder="22,00">
                @error('cost_price') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-category">{{ __('catalog::ui.form.category') }}</label>
                <select id="product-category" name="category_id">
                    <option value="">{{ __('catalog::ui.form.no_category') }}</option>
                    @foreach ($categories as $categoryItem)
                        <option value="{{ $categoryItem['category']->id }}" @selected(old('category_id', $product->category_id ?? '') === $categoryItem['category']->id)>{{ $categoryItem['path'] }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-tax-rate">{{ __('catalog::ui.form.tax_rate') }}</label>
                <select id="product-tax-rate" name="tax_rate_id" required>
                    @foreach ($taxRates as $taxRate)
                        <option value="{{ $taxRate->id }}" @selected(old('tax_rate_id', $product->tax_rate_id ?? ($taxRate->is_default ? $taxRate->id : null)) === $taxRate->id)>{{ $taxRate->name }}</option>
                    @endforeach
                </select>
                @error('tax_rate_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-unit">{{ __('catalog::ui.form.unit') }}</label>
                <select id="product-unit" name="unit_id" required>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $product->unit_id ?? '') === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
                @error('unit_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-currency">{{ __('catalog::ui.form.currency') }}</label>
                <input id="product-currency" name="currency" type="text" maxlength="3" value="{{ old('currency', $product->currency ?? 'XAF') }}">
                @error('currency') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-parent">{{ __('catalog::ui.form.parent_product') }}</label>
                <select id="product-parent" name="parent_product_id">
                    <option value="">{{ __('catalog::ui.form.no_parent') }}</option>
                    @foreach ($parentProducts as $parentProduct)
                        @continue($product !== null && $parentProduct->id === $product->id)
                        <option value="{{ $parentProduct->id }}" @selected(old('parent_product_id', $product->parent_product_id ?? '') === $parentProduct->id)>{{ $parentProduct->name }} ({{ $parentProduct->sku }})</option>
                    @endforeach
                </select>
                <p class="field-hint">{{ __('catalog::ui.form.parent_product_hint') }}</p>
                @error('parent_product_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="product-characteristics">{{ __('catalog::ui.form.characteristics') }}</label>
                <textarea id="product-characteristics" name="characteristics_text" rows="4" placeholder="{{ __('catalog::ui.form.characteristics_placeholder') }}">{{ old('characteristics_text', $characteristicsText) }}</textarea>
                <p class="field-hint">{{ __('catalog::ui.form.characteristics_hint') }}</p>
            </div>
        </div>

        <div class="form-field">
            <label for="product-description">{{ __('catalog::ui.form.description') }}</label>
            <textarea id="product-description" name="description" rows="3" maxlength="5000">{{ old('description', $product->description ?? '') }}</textarea>
        </div>
    </section>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ __('catalog::ui.form.cancel') }}</a>
    </div>
</form>
