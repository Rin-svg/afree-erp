@extends('layouts.app')

@section('title', __('ui.organization.title').' | Afree-ERP')
@section('breadcrumb', __('ui.organization.title'))

@section('content')
    <section class="page-section" aria-labelledby="organization-title">
        <header class="page-heading">
            <h1 id="organization-title">{{ __('ui.organization.title') }}</h1>
            <p class="page-description">{{ __('ui.organization.description') }}</p>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="notice notice-error" role="alert">{{ __('ui.common.errors') }}</p>
        @endif

        <form class="settings-form panel" method="post" action="{{ route('admin.organization.update') }}">
            @csrf
            @method('PATCH')
            <div class="form-field">
                <label for="organization-name">{{ __('ui.organization.name') }}</label>
                <input id="organization-name" name="name" maxlength="160" autocomplete="organization" value="{{ old('name', $organization->name) }}" required @if ($errors->has('name')) aria-invalid="true" aria-describedby="organization-name-error" @endif>
                @error('name') <p class="field-error" id="organization-name-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="organization-legal-name">{{ __('ui.organization.legal_name') }}</label>
                <input id="organization-legal-name" name="legal_name" maxlength="200" value="{{ old('legal_name', $organization->legal_name) }}" @if ($errors->has('legal_name')) aria-invalid="true" aria-describedby="organization-legal-name-error" @endif>
                @error('legal_name') <p class="field-error" id="organization-legal-name-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="organization-currency">{{ __('ui.organization.currency') }}</label>
                <input id="organization-currency" name="currency" maxlength="3" pattern="[A-Za-z]{3}" autocapitalize="characters" value="{{ old('currency', $organization->currency) }}" required @if ($errors->has('currency')) aria-invalid="true" aria-describedby="organization-currency-error" @endif>
                @error('currency') <p class="field-error" id="organization-currency-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="organization-locale">{{ __('ui.organization.locale') }}</label>
                <select id="organization-locale" name="locale" required @if ($errors->has('locale')) aria-invalid="true" aria-describedby="organization-locale-error" @endif>
                    <option value="fr" @selected(old('locale', $organization->locale) === 'fr')>Français</option>
                    <option value="en" @selected(old('locale', $organization->locale) === 'en')>English</option>
                </select>
                @error('locale') <p class="field-error" id="organization-locale-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="organization-timezone">{{ __('ui.organization.timezone') }}</label>
                <input id="organization-timezone" name="timezone" maxlength="64" autocomplete="off" value="{{ old('timezone', $organization->timezone) }}" required aria-describedby="organization-timezone-help" @if ($errors->has('timezone')) aria-invalid="true" aria-describedby="organization-timezone-help organization-timezone-error" @endif>
                <p class="field-hint" id="organization-timezone-help">{{ __('ui.organization.timezone_hint') }}</p>
                @error('timezone') <p class="field-error" id="organization-timezone-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">{{ __('ui.common.save') }}</button>
            </div>
        </form>
    </section>
@endsection
