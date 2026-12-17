<form class="settings-form sales-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('sales'))
        <p class="notice notice-error" role="alert">{{ $errors->first('sales') }}</p>
    @endif

    @php
        $customerOptions = $customers ?? [];
        $currencyOptions = $currencies ?? [$defaultCurrency];
    @endphp

    <div class="form-field">
        <label for="order-customer">{{ __('sales::ui.orders.form.customer_id') }}</label>
        <input id="order-customer" name="customer_id" type="text" list="order-customer-options" pattern="[0-9a-fA-F-]{36}" required value="{{ old('customer_id', $order->customer_id ?? '') }}" aria-describedby="order-customer-hint" aria-invalid="{{ $errors->has('customer_id') ? 'true' : 'false' }}">
        <datalist id="order-customer-options">
            @foreach ($customerOptions as $customer)
                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
            @endforeach
        </datalist>
        <p id="order-customer-hint" class="field-hint">{{ __('sales::ui.orders.form.customer_hint') }}</p>
        @error('customer_id')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="sales-form-grid">
        <div class="form-field">
            <label for="order-expected-date">{{ __('sales::ui.orders.form.expected_delivery_date') }}</label>
            <input id="order-expected-date" name="expected_delivery_date" type="date" value="{{ old('expected_delivery_date', $order?->expected_delivery_date?->format('Y-m-d')) }}">
            @error('expected_delivery_date')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @if ($order === null)
            <div class="form-field">
                <label for="order-currency">{{ __('sales::ui.orders.form.currency') }}</label>
                <select id="order-currency" name="currency">
                    @foreach ($currencyOptions as $currency)
                        <option value="{{ $currency }}" @selected(strtoupper((string) old('currency', $defaultCurrency)) === $currency)>{{ $currency }}</option>
                    @endforeach
                    @if (old('currency') && ! in_array(strtoupper((string) old('currency')), $currencyOptions, true))
                        <option value="{{ strtoupper((string) old('currency')) }}" selected>{{ strtoupper((string) old('currency')) }}</option>
                    @endif
                </select>
                @error('currency')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div class="form-field">
        <label for="order-notes">{{ __('sales::ui.orders.form.notes') }}</label>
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
