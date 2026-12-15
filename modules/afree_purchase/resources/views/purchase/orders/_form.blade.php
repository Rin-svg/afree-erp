<form class="settings-form purchase-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('purchase'))
        <p class="notice notice-error" role="alert">{{ $errors->first('purchase') }}</p>
    @endif

    <div class="form-field">
        <label for="order-supplier">{{ __('purchase::ui.orders.form.supplier_id') }}</label>
        <input id="order-supplier" name="supplier_id" type="text" pattern="[0-9a-fA-F-]{36}" required value="{{ old('supplier_id', $order->supplier_id ?? '') }}" aria-describedby="order-supplier-hint" aria-invalid="{{ $errors->has('supplier_id') ? 'true' : 'false' }}">
        <p id="order-supplier-hint" class="field-hint">{{ __('purchase::ui.orders.form.supplier_hint') }}</p>
        @error('supplier_id')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="purchase-form-grid">
        <div class="form-field">
            <label for="order-expected-date">{{ __('purchase::ui.orders.form.expected_date') }}</label>
            <input id="order-expected-date" name="expected_date" type="date" value="{{ old('expected_date', $order?->expected_date?->toDateString()) }}">
            @error('expected_date')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @if ($order === null)
            <div class="form-field">
                <label for="order-currency">{{ __('purchase::ui.orders.form.currency') }}</label>
                <input id="order-currency" name="currency" type="text" maxlength="3" pattern="[A-Za-z]{3}" value="{{ old('currency', $defaultCurrency) }}">
                @error('currency')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div class="form-field">
        <label for="order-notes">{{ __('purchase::ui.orders.form.notes') }}</label>
        <textarea id="order-notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $order->notes ?? '') }}</textarea>
        @error('notes')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ $cancelLabel }}</a>
    </div>
</form>
