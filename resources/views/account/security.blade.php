@extends('layouts.app')

@section('title', 'Sécurité du compte | Afree-ERP')
@section('breadcrumb', 'Sécurité du compte')

@section('content')
    <section aria-labelledby="security-title">
        <h1 id="security-title">Sécurité du compte</h1>
        <p>La double authentification protège votre compte avec un code temporaire en plus de votre mot de passe.</p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        @if ($recoveryCodes !== [])
            <section aria-labelledby="recovery-codes-title">
                <h2 id="recovery-codes-title">Codes de récupération</h2>
                <p>Chaque code ne peut être utilisé qu’une seule fois. Cette liste ne sera plus affichée après avoir quitté cette page.</p>
                <ul>
                    @foreach ($recoveryCodes as $code)
                        <li><code>{{ $code }}</code></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($enabledAt !== null)
            <h2>Double authentification activée</h2>
            <p>Activée le {{ $enabledAt->toDateTimeString() }}. Codes de récupération restants : {{ $unusedRecoveryCodes }}.</p>
            <form method="post" action="{{ route('account.security.mfa.disable') }}">
                @csrf
                @method('DELETE')
                <label for="disable-password">Mot de passe actuel</label>
                <input id="disable-password" name="password" type="password" autocomplete="current-password" required>
                @error('password') <p role="alert">{{ $message }}</p> @enderror
                <label for="disable-code">Code d’authentification ou code de récupération</label>
                <input id="disable-code" name="code" autocomplete="one-time-code" maxlength="40" required>
                @error('code') <p role="alert">{{ $message }}</p> @enderror
                <button type="submit">Désactiver la double authentification</button>
            </form>
        @elseif ($pendingSecret !== null)
            <h2>Configurer une application d’authentification</h2>
            <p>Ajoutez manuellement ce compte à votre application ou utilisez l’URI d’authentification.</p>
            <p>Clé secrète : <code>{{ $pendingSecret }}</code></p>
            <p><code>{{ $provisioningUri }}</code></p>
            <form method="post" action="{{ route('account.security.mfa.enable') }}">
                @csrf
                <label for="enable-code">Code à 6 chiffres de votre application</label>
                <input id="enable-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                @error('code') <p role="alert">{{ $message }}</p> @enderror
                <button type="submit">Confirmer et activer</button>
            </form>
        @else
            <h2>Double authentification désactivée</h2>
            <form method="post" action="{{ route('account.security.mfa.setup') }}">
                @csrf
                <button type="submit">Configurer la double authentification</button>
            </form>
        @endif

        <p><a href="{{ route('account.api-tokens') }}">Gérer mes jetons API</a></p>
    </section>
@endsection
