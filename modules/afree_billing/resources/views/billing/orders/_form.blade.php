<form class="settings-form billing-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('billing'))
        <p class="notice notice-error" role="alert">{{ $errors->first('billing') }}</p>
    @endif

    <div class="form-field">
        <label for="order-supplier">{{ __('billing::ui.orders.form.supplier_id') }}</label>
        @if ($suppliers === [])
            <p class="notice">
                {{ __('billing::ui.orders.form.no_suppliers') }}
                @if (\Illuminate\Support\Facades\Route::has('partners.index'))
                    <a class="billing-link" href="{{ route('partners.index') }}">{{ __('billing::ui.orders.form.suppliers_link') }}</a>
                @endif
            </p>
        @else
            <select id="order-supplier" name="supplier_id" required aria-describedby="order-supplier-hint" aria-invalid="{{ $errors->has('supplier_id') ? 'true' : 'false' }}">
                <option value="">{{ __('billing::ui.orders.form.supplier_placeholder') }}</option>
                @foreach ($suppliers as $supplierId => $supplierName)
                    <option value="{{ $supplierId }}" @selected((string) old('supplier_id', $order->supplier_id ?? '') === (string) $supplierId)>{{ $supplierName }}</option>
                @endforeach
            </select>
            <p id="order-supplier-hint" class="field-hint">{{ __('billing::ui.orders.form.supplier_hint') }}</p>
        @endif
        @error('supplier_id')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="billing-form-grid">
        <div class="form-field">
            <label for="order-expected-date">{{ __('billing::ui.orders.form.expected_date') }}</label>
            <input id="order-expected-date" name="expected_date" type="date" value="{{ old('expected_date', $order?->expected_date?->toDateString()) }}">
            @error('expected_date')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @if ($order === null)
            <div class="form-field">
                <label for="order-currency">{{ __('billing::ui.orders.form.currency') }}</label>
                <input id="order-currency" name="currency" type="text" maxlength="3" pattern="[A-Za-z]{3}" value="{{ old('currency', $defaultCurrency) }}">
                @error('currency')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div class="form-field">
        <label for="order-notes">{{ __('billing::ui.orders.form.notes') }}</label>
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
