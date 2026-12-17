@php($editing = $site !== null)

<form class="org-panel" method="post" action="{{ $editing ? route('org.sites.update', ['site' => $site->id]) : route('org.sites.store') }}">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    @if ($errors->any())
        <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
    @endif

    <div class="org-form-grid">
        <div class="org-field">
            <label for="site-code">{{ __('org::ui.sites.code') }}</label>
            @if ($editing)
                <input id="site-code" type="text" value="{{ $site->code }}" disabled>
            @else
                <input id="site-code" name="code" type="text" maxlength="32" required pattern="[A-Za-z0-9_\-]+" value="{{ old('code') }}">
                <p class="org-field-hint">{{ __('org::ui.sites.code_hint') }}</p>
                @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            @endif
        </div>
        <div class="org-field">
            <label for="site-name">{{ __('org::ui.sites.name') }}</label>
            <input id="site-name" name="name" type="text" maxlength="120" required value="{{ old('name', $site?->name) }}">
            @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="site-address">{{ __('org::ui.sites.address') }}</label>
            <input id="site-address" name="address" type="text" maxlength="255" value="{{ old('address', $site?->address) }}">
            @error('address') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="site-city">{{ __('org::ui.sites.city') }}</label>
            <input id="site-city" name="city" type="text" maxlength="120" value="{{ old('city', $site?->city) }}">
            @error('city') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="site-country-code">{{ __('org::ui.sites.country_code') }}</label>
            <input id="site-country-code" name="country_code" type="text" maxlength="2" value="{{ old('country_code', $site?->country_code) }}">
            @error('country_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
    </div>

    <input type="hidden" name="is_headquarters" value="0">
    <label class="org-check">
        <input type="checkbox" name="is_headquarters" value="1" @checked((bool) old('is_headquarters', $site?->is_headquarters ?? false))>
        {{ __('org::ui.sites.headquarters') }}
    </label>

    @if ($editing)
        <input type="hidden" name="is_active" value="0">
        <label class="org-check">
            <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $site?->is_active ?? true))>
            {{ __('org::ui.sites.active') }}
        </label>
    @endif

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $editing ? __('org::ui.sites.edit_submit') : __('org::ui.sites.create_submit') }}</button>
        <a class="button" href="{{ route('org.sites.index') }}">{{ __('org::ui.common.cancel') }}</a>
    </div>
</form>
