<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f6f7">
    <title>Récupération du compte | Afree-ERP</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login-shell">
    <section class="welcome-panel">
        <a class="brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true">A</span><span>Afree-ERP<small>Gestion intégrée</small></span></a>
        <div class="welcome-copy">
            <p class="eyebrow">Récupération sécurisée</p>
            <h1>Retrouvons l’accès <span>à votre espace.</span></h1>
            <p>Un lien temporaire peut être envoyé à l’adresse associée à votre compte.</p>
        </div>
    </section>
    <section class="form-panel" aria-labelledby="recovery-title">
        <div class="form-wrap">
            <div class="form-heading">
                <p class="eyebrow">Afree-ERP</p>
                <h2 id="recovery-title">Mot de passe oublié</h2>
                <p>Saisissez votre adresse e-mail professionnelle.</p>
            </div>
            @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
            <form method="post" action="{{ route('password.email') }}" class="login-form">
                @csrf
                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required autofocus>
                    @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button class="submit-button" type="submit"><span>Envoyer le lien</span></button>
            </form>
            <p class="form-footer"><a href="{{ route('login') }}">Retour à la connexion</a></p>
        </div>
    </section>
</main>
</body>
</html>
