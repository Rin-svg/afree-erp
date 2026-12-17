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
        <label for="quote-customer">{{ __('sales::ui.quotes.form.customer_id') }}</label>
        <input id="quote-customer" name="customer_id" type="text" list="quote-customer-options" pattern="[0-9a-fA-F-]{36}" required value="{{ old('customer_id', $quote->customer_id ?? '') }}" aria-describedby="quote-customer-hint" aria-invalid="{{ $errors->has('customer_id') ? 'true' : 'false' }}">
        <datalist id="quote-customer-options">
            @foreach ($customerOptions as $customer)
                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
            @endforeach
        </datalist>
        <p id="quote-customer-hint" class="field-hint">{{ __('sales::ui.quotes.form.customer_hint') }}</p>
        @error('customer_id')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="sales-form-grid">
        <div class="form-field">
            <label for="quote-valid-until">{{ __('sales::ui.quotes.form.valid_until') }}</label>
            <input id="quote-valid-until" name="valid_until" type="date" value="{{ old('valid_until', $quote?->valid_until?->format('Y-m-d')) }}">
            @error('valid_until')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @if ($quote === null)
            <div class="form-field">
                <label for="quote-currency">{{ __('sales::ui.quotes.form.currency') }}</label>
                <select id="quote-currency" name="currency">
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
        <label for="quote-notes">{{ __('sales::ui.quotes.form.notes') }}</label>
        <textarea id="quote-notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $quote->notes ?? '') }}</textarea>
        @error('notes')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ $cancelLabel }}</a>
    </div>
</form>
