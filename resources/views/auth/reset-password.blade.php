<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>Nouveau mot de passe | Afree-ERP</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel">
        <a class="brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true">A</span><span>Afree-ERP<small>Gestion intégrée</small></span></a>
        <div class="welcome-copy">
            <p class="eyebrow">Récupération sécurisée</p>
            <h1>Choisissez un nouveau <span>mot de passe.</span></h1>
            <p>Les sessions et jetons API existants seront révoqués après la modification.</p>
        </div>
    </section>
    <section class="form-panel" aria-labelledby="reset-title">
        <div class="form-wrap">
            <div class="form-heading">
                <p class="eyebrow">Afree-ERP</p>
                <h2 id="reset-title">Créer un nouveau mot de passe</h2>
            </div>
            <form method="post" action="{{ route('password.update') }}" class="login-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email', $email) }}" required>
                    @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password">Nouveau mot de passe (12 caractères minimum)</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                    @error('password') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirmer le mot de passe</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                </div>
                <button class="submit-button" type="submit"><span>Mettre à jour</span></button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
