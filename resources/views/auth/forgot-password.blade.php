<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>{{ __('ui.auth.forgot_title') }} | Afree-ERP</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('afree-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel">
        <a class="brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true"><img src="{{ asset('afree-mark.svg') }}" width="24" height="24" alt=""></span><span>Afree-ERP<small>{{ __('ui.brand.tagline') }}</small></span></a>
        <div class="welcome-copy">
            <p class="eyebrow">{{ __('ui.auth.recovery_eyebrow') }}</p>
            <h1>{{ __('ui.auth.recovery_title') }} <span>{{ __('ui.auth.recovery_highlight') }}</span></h1>
            <p>{{ __('ui.auth.recovery_description') }}</p>
        </div>
    </section>
    <section class="form-panel" aria-labelledby="recovery-title">
        <div class="form-wrap">
            @include('components.locale-switcher')
            <div class="form-heading">
                <p class="eyebrow">Afree-ERP</p>
                <h2 id="recovery-title">{{ __('ui.auth.forgot_title') }}</h2>
                <p>{{ __('ui.auth.forgot_description') }}</p>
            </div>
            @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
            <form method="post" action="{{ route('password.email') }}" class="login-form">
                @csrf
                <div class="field">
                    <label for="email">{{ __('ui.auth.email') }}</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required autofocus @if ($errors->has('email')) aria-invalid="true" aria-describedby="recovery-email-error" @endif>
                    @error('email') <p class="field-error" id="recovery-email-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button class="submit-button" type="submit"><span>{{ __('ui.auth.send_link') }}</span></button>
            </form>
            <p class="form-footer"><a href="{{ route('login') }}">{{ __('ui.auth.back_login') }}</a></p>
        </div>
    </section>
</main>
</body>
</html>
