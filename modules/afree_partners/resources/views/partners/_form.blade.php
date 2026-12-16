<form class="settings-form partners-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('partner'))
        <p class="notice notice-error" role="alert">{{ $errors->first('partner') }}</p>
    @endif

    <div class="form-field">
        <label for="partner-name">{{ __('partners::ui.form.name') }}</label>
        <input
            id="partner-name"
            name="name"
            type="text"
            maxlength="255"
            required
            value="{{ old('name', $partner->name ?? '') }}"
            placeholder="{{ __('partners::ui.form.name_placeholder') }}"
            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
        >
        @error('name')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <fieldset class="partners-fieldset">
        <legend>{{ __('partners::ui.form.roles') }}</legend>
        <p class="field-hint">{{ __('partners::ui.form.roles_hint') }}</p>
        <label class="partners-check">
            <input type="hidden" name="is_customer" value="0">
            <input type="checkbox" name="is_customer" value="1" @checked(old('is_customer', $partner->is_customer ?? false))>
            <span>{{ __('partners::ui.form.customer') }}</span>
        </label>
        <label class="partners-check">
            <input type="hidden" name="is_supplier" value="0">
            <input type="checkbox" name="is_supplier" value="1" @checked(old('is_supplier', $partner->is_supplier ?? false))>
            <span>{{ __('partners::ui.form.supplier') }}</span>
        </label>
    </fieldset>

    <div class="partners-form-grid">
        <div class="form-field">
            <label for="partner-email">{{ __('partners::ui.form.email') }}</label>
            <input
                id="partner-email"
                name="email"
                type="email"
                maxlength="255"
                value="{{ old('email', $partner->email ?? '') }}"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
            >
            @error('email')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="partner-phone">{{ __('partners::ui.form.phone') }}</label>
            <input
                id="partner-phone"
                name="phone"
                type="text"
                maxlength="50"
                value="{{ old('phone', $partner->phone ?? '') }}"
                aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
            >
            @error('phone')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="partner-tax-number">{{ __('partners::ui.form.tax_number') }}</label>
            <input
                id="partner-tax-number"
                name="tax_number"
                type="text"
                maxlength="64"
                value="{{ old('tax_number', $partner->tax_number ?? '') }}"
                aria-invalid="{{ $errors->has('tax_number') ? 'true' : 'false' }}"
            >
            @error('tax_number')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ $cancelLabel }}</a>
    </div>
</form>
