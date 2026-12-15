<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>{{ __('ui.auth.mfa_title') }} | Afree-ERP</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('afree-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel" aria-labelledby="welcome-title">
        <a class="brand" href="{{ route('login') }}" aria-label="Afree-ERP">
            <span class="brand-mark" aria-hidden="true"><img src="{{ asset('afree-mark.svg') }}" width="24" height="24" alt=""></span>
            <span>Afree-ERP<small>Gestion intégrée</small></span>
        </a>
        <div class="welcome-copy">
            <p class="eyebrow">{{ __('ui.auth.mfa_eyebrow') }}</p>
            <h1 id="welcome-title">{{ __('ui.auth.mfa_heading') }} <span>{{ __('ui.auth.mfa_highlight') }}</span></h1>
            <p>{{ __('ui.auth.mfa_description') }}</p>
        </div>
    </section>
    <section class="form-panel" aria-labelledby="challenge-title">
        <div class="form-wrap">
            @include('components.locale-switcher')
            <div class="form-heading">
                <p class="eyebrow">{{ __('ui.auth.mfa_required') }}</p>
                <h2 id="challenge-title">{{ __('ui.auth.mfa_prompt') }}</h2>
                <p>{{ __('ui.auth.mfa_instructions') }}</p>
            </div>
            <form method="post" action="{{ route('login.mfa.verify') }}" class="login-form">
                @csrf
                <div class="field">
                    <label for="code">{{ __('ui.auth.mfa_code') }}</label>
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="40" required autofocus @if ($errors->has('code')) aria-invalid="true" aria-describedby="mfa-code-error" @endif>
                    @error('code') <p class="field-error" id="mfa-code-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button class="submit-button" type="submit"><span>{{ __('ui.auth.verify') }}</span></button>
            </form>
            <p class="form-footer"><a href="{{ route('login') }}">{{ __('ui.auth.restart') }}</a></p>
        </div>
    </section>
</main>
</body>
</html>
