<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>Connexion | Afree-ERP</title>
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
            <span>Afree-ERP<small>Gestion intégrée</small></span>
        </a>

        <div class="welcome-copy">
            <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span>Votre espace de travail</p>
            <h1 id="welcome-title">Le travail avance mieux <span>ensemble.</span></h1>
            <p>Retrouvez vos outils métier, vos équipes et vos données dans un espace unique, pensé pour votre activité.</p>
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
            <span class="art-tile tile-one">Ventes</span>
            <span class="art-tile tile-two">Équipe</span>
            <span class="art-tile tile-three">Activité</span>
            <span class="art-spark spark-one">✳</span>
            <span class="art-spark spark-two">✳</span>
        </div>

        <p class="welcome-footer">Une plateforme claire pour mieux piloter votre entreprise.</p>
    </section>

    <section class="form-panel" aria-labelledby="login-title">
        <div class="form-wrap">
            @if (session('status'))
                <p role="status">{{ session('status') }}</p>
            @endif
            <div class="form-heading">
                <span class="mobile-mark" aria-hidden="true">A</span>
                <p class="eyebrow">Bienvenue sur Afree-ERP</p>
                <h2 id="login-title">Connectez-vous</h2>
                <p>Utilisez les identifiants de votre compte professionnel.</p>
            </div>

            <form method="post" action="{{ route('login.store') }}" class="login-form">
                @csrf

                <div class="field">
                    <label for="email">Adresse e-mail</label>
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
                        aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}"
                        @class(['field-input', 'field-input-error' => $errors->has('email')])
                    >
                    @error('email')
                        <p class="field-error" id="email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <div class="label-row">
                        <label for="password">Mot de passe</label>
                        <a href="{{ route('password.request') }}">Mot de passe oublié&nbsp;?</a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @class(['field-input', 'field-input-error' => $errors->has('password')])
                    >
                    @error('password')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label class="remember">
                    <input type="checkbox" name="remember" value="1">
                    <span>Se souvenir de moi</span>
                </label>

                <button class="submit-button" type="submit">
                    <span>Se connecter</span>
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
                <span>Connexion protégée<br><small>Vos données restent privées et sécurisées.</small></span>
            </div>

            <p class="form-footer">Besoin d’un compte&nbsp;? Contactez l’administrateur de votre organisation.</p>
        </div>
    </section>
</main>
</body>
</html>
