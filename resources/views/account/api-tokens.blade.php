@extends('layouts.app')

@section('title', 'Jetons API | Afree-ERP')
@section('breadcrumb', 'Jetons API')

@section('content')
    <section aria-labelledby="tokens-title">
        <h1 id="tokens-title">Jetons API</h1>
        <p>Créez un jeton nominatif limité à vos permissions. Il expirera par défaut dans {{ $defaultExpirationDays }} jours.</p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <h2>Créer un jeton</h2>
        <form method="post" action="{{ route('account.api-tokens.store') }}">
            @csrf
            <label for="token-name">Nom d’usage</label>
            <input id="token-name" name="name" maxlength="255" required value="{{ old('name') }}">
            @error('name') <p role="alert">{{ $message }}</p> @enderror

            <label for="token-expiration">Expiration (jours, maximum {{ $maximumExpirationDays }})</label>
            <input id="token-expiration" name="expires_in_days" type="number" min="1" max="{{ $maximumExpirationDays }}" value="{{ old('expires_in_days', $defaultExpirationDays) }}" required>
            @error('expires_in_days') <p role="alert">{{ $message }}</p> @enderror

            <fieldset>
                <legend>Permissions de ce jeton</legend>
                @forelse ($permissions as $permission)
                    <label>
                        <input type="checkbox" name="abilities[]" value="{{ $permission }}" @checked(in_array($permission, old('abilities', []), true))>
                        {{ $permission }}
                    </label>
                @empty
                    <p>Aucune permission ne peut être déléguée avec votre compte.</p>
                @endforelse
            </fieldset>
            @error('abilities') <p role="alert">{{ $message }}</p> @enderror
            @error('abilities.*') <p role="alert">{{ $message }}</p> @enderror

            <button type="submit" @disabled($permissions->isEmpty())>Créer le jeton</button>
        </form>

        <h2>Jetons actifs</h2>
        @if ($tokens->isEmpty())
            <p>Aucun jeton API.</p>
        @else
            <table>
                <thead>
                    <tr><th>Nom</th><th>Créé</th><th>Dernière utilisation</th><th>Expiration</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @foreach ($tokens as $token)
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td>{{ $token->created_at?->toDateTimeString() }}</td>
                            <td>{{ $token->last_used_at?->toDateTimeString() ?? 'Jamais' }}</td>
                            <td>{{ $token->expires_at?->toDateTimeString() }}</td>
                            <td>
                                <form method="post" action="{{ route('account.api-tokens.destroy', $token->getKey()) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Révoquer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
