@php($idPrefix = $idPrefix ?? 'address')

<div class="partners-form-grid">
    <div class="form-field">
        <label for="{{ $idPrefix }}-type">{{ __('partners::ui.addresses.type') }}</label>
        <select id="{{ $idPrefix }}-type" name="type" required>
            @foreach (\Afree\Partners\Domain\AddressType::cases() as $addressType)
                <option value="{{ $addressType->value }}" @selected(old('type', $address->type ?? \Afree\Partners\Domain\AddressType::Billing->value) === $addressType->value)>{{ __('partners::ui.address_type.'.$addressType->value) }}</option>
            @endforeach
        </select>
        @error('type')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-line1">{{ __('partners::ui.addresses.line1') }}</label>
        <input id="{{ $idPrefix }}-line1" name="line1" type="text" maxlength="255" required value="{{ old('line1', $address->line1 ?? '') }}" placeholder="{{ __('partners::ui.addresses.line1_placeholder') }}">
        @error('line1')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-line2">{{ __('partners::ui.addresses.line2') }}</label>
        <input id="{{ $idPrefix }}-line2" name="line2" type="text" maxlength="255" value="{{ old('line2', $address->line2 ?? '') }}">
        @error('line2')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-city">{{ __('partners::ui.addresses.city') }}</label>
        <input id="{{ $idPrefix }}-city" name="city" type="text" maxlength="100" required value="{{ old('city', $address->city ?? '') }}">
        @error('city')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-postal-code">{{ __('partners::ui.addresses.postal_code') }}</label>
        <input id="{{ $idPrefix }}-postal-code" name="postal_code" type="text" maxlength="20" value="{{ old('postal_code', $address->postal_code ?? '') }}">
        @error('postal_code')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-country">{{ __('partners::ui.addresses.country') }}</label>
        <input id="{{ $idPrefix }}-country" name="country" type="text" maxlength="2" required value="{{ old('country', $address->country ?? '') }}" placeholder="{{ __('partners::ui.addresses.country_placeholder') }}" autocapitalize="characters">
        @error('country')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>

<label class="partners-check">
    <input type="hidden" name="is_default" value="0">
    <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default ?? false))>
    <span>{{ __('partners::ui.addresses.default') }}</span>
</label>
