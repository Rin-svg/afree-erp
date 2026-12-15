@extends('layouts.app')

@section('title', __('ui.security.title').' | Afree-ERP')
@section('breadcrumb', __('ui.security.title'))

@section('content')
    <section class="page-section" aria-labelledby="security-title">
        <header class="page-heading">
            <h1 id="security-title">{{ __('ui.security.title') }}</h1>
            <p class="page-description">{{ __('ui.security.description') }}</p>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="notice notice-error" role="alert">{{ __('ui.common.errors') }}</p>
        @endif

        @if ($recoveryCodes !== [])
            <section class="panel settings-form" aria-labelledby="recovery-codes-title">
                <h2 id="recovery-codes-title">{{ __('ui.security.recovery_title') }}</h2>
                <p>{{ __('ui.security.recovery_description') }}</p>
                <ul>
                    @foreach ($recoveryCodes as $code)
                        <li><code>{{ $code }}</code></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($enabledAt !== null)
            <section class="panel settings-form" aria-labelledby="mfa-enabled-title">
                <h2 id="mfa-enabled-title">{{ __('ui.security.enabled') }}</h2>
                <p>{{ __('ui.security.enabled_at', ['date' => $enabledAt->toDateTimeString(), 'count' => $unusedRecoveryCodes]) }}</p>
                <form method="post" action="{{ route('account.security.mfa.disable') }}">
                    @csrf
                    @method('DELETE')
                    <div class="form-field">
                        <label for="disable-password">{{ __('ui.security.password') }}</label>
                        <input id="disable-password" name="password" type="password" autocomplete="current-password" required @if ($errors->has('password')) aria-invalid="true" aria-describedby="disable-password-error" @endif>
                        @error('password') <p class="field-error" id="disable-password-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-field">
                        <label for="disable-code">{{ __('ui.security.code') }}</label>
                        <input id="disable-code" name="code" autocomplete="one-time-code" maxlength="40" required @if ($errors->has('code')) aria-invalid="true" aria-describedby="disable-code-error" @endif>
                        @error('code') <p class="field-error" id="disable-code-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button class="button button-primary" type="submit">{{ __('ui.security.disable') }}</button>
                </form>
            </section>
        @elseif ($pendingSecret !== null)
            <section class="panel settings-form" aria-labelledby="mfa-setup-title">
                <h2 id="mfa-setup-title">{{ __('ui.security.setup_title') }}</h2>
                <p>{{ __('ui.security.setup_description') }}</p>
                <p>{{ __('ui.security.secret') }}: <code>{{ $pendingSecret }}</code></p>
                <p><code>{{ $provisioningUri }}</code></p>
                <form method="post" action="{{ route('account.security.mfa.enable') }}">
                    @csrf
                    <div class="form-field">
                        <label for="enable-code">{{ __('ui.security.setup_code') }}</label>
                        <input id="enable-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required @if ($errors->has('code')) aria-invalid="true" aria-describedby="enable-code-error" @endif>
                        @error('code') <p class="field-error" id="enable-code-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button class="button button-primary" type="submit">{{ __('ui.security.confirm_enable') }}</button>
                </form>
            </section>
        @else
            <section class="panel settings-form" aria-labelledby="mfa-disabled-title">
                <h2 id="mfa-disabled-title">{{ __('ui.security.disabled') }}</h2>
                <form method="post" action="{{ route('account.security.mfa.setup') }}">
                    @csrf
                    <button class="button button-primary" type="submit">{{ __('ui.security.configure') }}</button>
                </form>
            </section>
        @endif

        <p><a class="module-link" href="{{ route('account.api-tokens') }}">{{ __('ui.security.tokens_link') }}</a></p>
    </section>
@endsection
