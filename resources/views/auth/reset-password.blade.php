<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>{{ __('ui.auth.reset_title') }} | Afree-ERP</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('afree-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel">
        <a class="brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true"><img src="{{ asset('afree-mark.svg') }}" width="24" height="24" alt=""></span><span>Afree-ERP<small>{{ __('ui.brand.tagline') }}</small></span></a>
        <div class="welcome-copy">
            <p class="eyebrow">{{ __('ui.auth.recovery_eyebrow') }}</p>
            <h1>{{ __('ui.auth.reset_choose') }} <span>{{ __('ui.auth.reset_highlight') }}</span></h1>
            <p>{{ __('ui.auth.reset_description') }}</p>
        </div>
    </section>
    <section class="form-panel" aria-labelledby="reset-title">
        <div class="form-wrap">
            @include('components.locale-switcher')
            <div class="form-heading">
                <p class="eyebrow">Afree-ERP</p>
                <h2 id="reset-title">{{ __('ui.auth.reset_heading') }}</h2>
            </div>
            <form method="post" action="{{ route('password.update') }}" class="login-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="field">
                    <label for="email">{{ __('ui.auth.email') }}</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email', $email) }}" required @if ($errors->has('email')) aria-invalid="true" aria-describedby="reset-email-error" @endif>
                    @error('email') <p class="field-error" id="reset-email-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password">{{ __('ui.auth.new_password') }}</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required @if ($errors->has('password')) aria-invalid="true" aria-describedby="reset-password-error" @endif>
                    @error('password') <p class="field-error" id="reset-password-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">{{ __('ui.auth.confirm_password') }}</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                </div>
                <button class="submit-button" type="submit"><span>{{ __('ui.auth.update_password') }}</span></button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
