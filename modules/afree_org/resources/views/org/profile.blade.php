@extends('layouts.app')

@section('title', __('org::ui.profile.title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.profile'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-profile-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-profile-title">{{ __('org::ui.profile.heading') }}</h1>
                <p class="page-description">{{ __('org::ui.profile.description') }}</p>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <form class="org-panel" method="post" action="{{ route('org.profile.update') }}">
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
                @endif

                <div class="org-form-grid">
                    <div class="org-field">
                        <label for="profile-legal-name">{{ __('org::ui.profile.legal_name') }}</label>
                        <input id="profile-legal-name" name="legal_name" type="text" maxlength="160" required value="{{ old('legal_name', $profile?->legal_name) }}">
                        @error('legal_name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-trade-name">{{ __('org::ui.profile.trade_name') }}</label>
                        <input id="profile-trade-name" name="trade_name" type="text" maxlength="160" value="{{ old('trade_name', $profile?->trade_name) }}">
                        @error('trade_name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-tax-id">{{ __('org::ui.profile.tax_id') }}</label>
                        <input id="profile-tax-id" name="tax_id" type="text" maxlength="64" value="{{ old('tax_id', $profile?->tax_id) }}">
                        @error('tax_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-registration-number">{{ __('org::ui.profile.registration_number') }}</label>
                        <input id="profile-registration-number" name="registration_number" type="text" maxlength="64" value="{{ old('registration_number', $profile?->registration_number) }}">
                        @error('registration_number') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-email">{{ __('org::ui.profile.email') }}</label>
                        <input id="profile-email" name="email" type="email" maxlength="160" value="{{ old('email', $profile?->email) }}">
                        @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-phone">{{ __('org::ui.profile.phone') }}</label>
                        <input id="profile-phone" name="phone" type="text" maxlength="40" value="{{ old('phone', $profile?->phone) }}">
                        @error('phone') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-website">{{ __('org::ui.profile.website') }}</label>
                        <input id="profile-website" name="website" type="url" maxlength="255" placeholder="https://" value="{{ old('website', $profile?->website) }}">
                        @error('website') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-address">{{ __('org::ui.profile.address') }}</label>
                        <input id="profile-address" name="address" type="text" maxlength="255" value="{{ old('address', $profile?->address) }}">
                        @error('address') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-city">{{ __('org::ui.profile.city') }}</label>
                        <input id="profile-city" name="city" type="text" maxlength="120" value="{{ old('city', $profile?->city) }}">
                        @error('city') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="org-field">
                        <label for="profile-country-code">{{ __('org::ui.profile.country_code') }}</label>
                        <input id="profile-country-code" name="country_code" type="text" maxlength="2" value="{{ old('country_code', $profile?->country_code) }}">
                        @error('country_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('org::ui.profile.submit') }}</button>
                </div>
            </form>
        </section>
    </div>
@endsection
