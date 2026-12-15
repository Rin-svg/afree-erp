<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>{{ __('ui.auth.login_title') }} | Afree-ERP</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel" aria-labelledby="welcome-title">
        <a class="brand" href="{{ route('login') }}" aria-label="Afree-ERP, accueil">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M5 18.5 11.7 5h.6L19 18.5h-3.1l-1.3-2.8H9.4l-1.3 2.8H5Zm5.6-5.3h2.8L12 10.1l-1.4 3.1Z" fill="currentColor"/>
                    <path d="M7.2 20.5h9.6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </span>
            <span>Afree-ERP<small>{{ __('ui.brand.tagline') }}</small></span>
        </a>

        <div class="welcome-copy">
            <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span>{{ __('ui.brand.workspace') }}</p>
            <h1 id="welcome-title">{{ __('ui.auth.welcome_title') }} <span>{{ __('ui.auth.welcome_highlight') }}</span></h1>
            <p>{{ __('ui.auth.welcome_description') }}</p>
        </div>

        <div class="artwork" aria-hidden="true">
            <div class="art-orbit orbit-one"></div>
            <div class="art-orbit orbit-two"></div>
            <div class="art-center">
                <svg viewBox="0 0 48 48" fill="none">
                    <path d="M8 13.5A3.5 3.5 0 0 1 11.5 10h10a3.5 3.5 0 0 1 3.5 3.5v10a3.5 3.5 0 0 1-3.5 3.5h-10A3.5 3.5 0 0 1 8 23.5v-10ZM27 13.5a3.5 3.5 0 0 1 3.5-3.5h6a3.5 3.5 0 0 1 3.5 3.5v6a3.5 3.5 0 0 1-3.5 3.5h-6a3.5 3.5 0 0 1-3.5-3.5v-6ZM27 33.5a3.5 3.5 0 0 1 3.5-3.5h6a3.5 3.5 0 0 1 3.5 3.5v1a3.5 3.5 0 0 1-3.5 3.5h-6a3.5 3.5 0 0 1-3.5-3.5v-1ZM8 33.5a3.5 3.5 0 0 1 3.5-3.5h10a3.5 3.5 0 0 1 3.5 3.5v1a3.5 3.5 0 0 1-3.5 3.5h-10A3.5 3.5 0 0 1 8 34.5v-1Z" fill="currentColor"/>
                    <circle cx="17.5" cy="17.5" r="2" fill="#ffb22f"/>
                </svg>
            </div>
            <span class="art-tile tile-one">{{ __('ui.auth.art_sales') }}</span>
            <span class="art-tile tile-two">{{ __('ui.auth.art_team') }}</span>
            <span class="art-tile tile-three">{{ __('ui.auth.art_activity') }}</span>
            <span class="art-spark spark-one">✳</span>
            <span class="art-spark spark-two">✳</span>
        </div>

        <p class="welcome-footer">{{ __('ui.auth.welcome_footer') }}</p>
    </section>

    <section class="form-panel" aria-labelledby="login-title">
        <div class="form-wrap">
            @include('components.locale-switcher')
            @if (session('status'))
                <p role="status">{{ session('status') }}</p>
            @endif
            <div class="form-heading">
                <span class="mobile-mark" aria-hidden="true">A</span>
                <p class="eyebrow">{{ __('ui.auth.welcome') }}</p>
                <h2 id="login-title">{{ __('ui.auth.login_heading') }}</h2>
                <p>{{ __('ui.auth.login_description') }}</p>
            </div>

            <form method="post" action="{{ route('login.store') }}" class="login-form">
                @csrf

                <div class="field">
                    <label for="email">{{ __('ui.auth.email') }}</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        inputmode="email"
                        maxlength="254"
                        required
                        autofocus
                        @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        @class(['field-input', 'field-input-error' => $errors->has('email')])
                    >
                    @error('email')
                        <p class="field-error" id="email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <div class="label-row">
                        <label for="password">{{ __('ui.auth.password') }}</label>
                        <a href="{{ route('password.request') }}">{{ __('ui.auth.forgot') }}</a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @class(['field-input', 'field-input-error' => $errors->has('password')])
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                    >
                    @error('password')
                        <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label class="remember">
                    <input type="checkbox" name="remember" value="1">
                    <span>{{ __('ui.auth.remember') }}</span>
                </label>

                <button class="submit-button" type="submit">
                    <span>{{ __('ui.auth.submit') }}</span>
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </form>

            <div class="security-note">
                <span class="lock-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none">
                        <rect x="4.25" y="8.25" width="11.5" height="8" rx="1.75" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M6.75 8V5.75a3.25 3.25 0 0 1 6.5 0V8m-3.25 3v2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>{{ __('ui.auth.secure') }}<br><small>{{ __('ui.auth.secure_description') }}</small></span>
            </div>

            <p class="form-footer">{{ __('ui.auth.contact_admin') }}</p>
        </div>
    </section>
</main>
</body>
</html>
