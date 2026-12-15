@extends('layouts.app')

@section('title', __('ui.account.profile_title').' | Afree-ERP')
@section('breadcrumb', __('ui.account.profile_title'))

@section('content')
    <section class="page-section" aria-labelledby="profile-title">
        <header class="page-heading">
            <h1 id="profile-title">{{ __('ui.account.profile_title') }}</h1>
            <p class="page-description">{{ __('ui.account.profile_description') }}</p>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="notice notice-error" role="alert">{{ __('ui.common.errors') }}</p>
        @endif

        <form class="settings-form panel" method="post" action="{{ route('account.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <div class="form-field">
                <label for="profile-photo">{{ __('ui.account.profile_photo') }}</label>
                @if ($user->profile_photo_path)
                    <details class="profile-photo-viewer">
                        <summary class="profile-photo-preview" aria-label="{{ __('ui.account.profile_photo_view') }}">
                            <img src="{{ route('account.profile.photo') }}" alt="">
                        </summary>
                        <div class="profile-photo-expanded">
                            <img src="{{ route('account.profile.photo') }}" alt="{{ __('ui.account.profile_photo') }}">
                        </div>
                    </details>
                    <p class="field-hint">{{ __('ui.account.profile_photo_view_hint') }}</p>
                @else
                    <div class="profile-photo-preview" aria-hidden="true">
                        <span>{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                    </div>
                @endif
                <input id="profile-photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" @if ($errors->has('profile_photo')) aria-invalid="true" aria-describedby="profile-photo-help profile-photo-error" @else aria-describedby="profile-photo-help" @endif>
                <p class="field-hint" id="profile-photo-help">{{ __('ui.account.profile_photo_hint') }}</p>
                @error('profile_photo') <p class="field-error" id="profile-photo-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="profile-name">{{ __('ui.account.name') }}</label>
                <input id="profile-name" name="name" maxlength="160" autocomplete="name" value="{{ old('name', $user->name) }}" required @if ($errors->has('name')) aria-invalid="true" aria-describedby="profile-name-error" @endif>
                @error('name') <p class="field-error" id="profile-name-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label for="profile-email">{{ __('ui.account.email') }}</label>
                <input id="profile-email" type="email" value="{{ $user->email }}" readonly autocomplete="email" aria-describedby="profile-email-help">
                <p class="field-hint" id="profile-email-help">{{ __('ui.account.email_readonly') }}</p>
            </div>
            <div class="form-field">
                <label for="profile-locale">{{ __('ui.account.locale') }}</label>
                <select id="profile-locale" name="locale" aria-describedby="profile-locale-help">
                    <option value="" @selected(old('locale', $user->locale ?? '') === '')>{{ __('ui.common.organization_default') }}</option>
                    <option value="fr" @selected(old('locale', $user->locale) === 'fr')>Français</option>
                    <option value="en" @selected(old('locale', $user->locale) === 'en')>English</option>
                </select>
                <p class="field-hint" id="profile-locale-help">{{ __('ui.account.locale_hint') }}</p>
                @error('locale') <p class="field-error" id="profile-locale-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">{{ __('ui.common.save') }}</button>
            </div>
        </form>
    </section>
@endsection
