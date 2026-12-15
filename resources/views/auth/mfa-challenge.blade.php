<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>Vérification en deux étapes | Afree-ERP</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel" aria-labelledby="welcome-title">
        <a class="brand" href="{{ route('login') }}" aria-label="Afree-ERP">
            <span class="brand-mark" aria-hidden="true">A</span>
            <span>Afree-ERP<small>Gestion intégrée</small></span>
        </a>
        <div class="welcome-copy">
            <p class="eyebrow">Sécurité du compte</p>
            <h1 id="welcome-title">Une étape de plus, <span>en toute sécurité.</span></h1>
            <p>Confirmez votre identité avec votre application d’authentification ou un code de récupération.</p>
        </div>
    </section>
    <section class="form-panel" aria-labelledby="challenge-title">
        <div class="form-wrap">
            <div class="form-heading">
                <p class="eyebrow">Vérification requise</p>
                <h2 id="challenge-title">Confirmez votre connexion</h2>
                <p>Saisissez le code temporaire à 6 chiffres ou un code de récupération.</p>
            </div>
            <form method="post" action="{{ route('login.mfa.verify') }}" class="login-form">
                @csrf
                <div class="field">
                    <label for="code">Code de sécurité</label>
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="40" required autofocus>
                    @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button class="submit-button" type="submit"><span>Vérifier</span></button>
            </form>
            <p class="form-footer"><a href="{{ route('login') }}">Recommencer la connexion</a></p>
        </div>
    </section>
</main>
</body>
</html>
