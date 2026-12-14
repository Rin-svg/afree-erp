@extends('layouts.app')

@section('title', 'Administration des utilisateurs | Afree-ERP')
@section('breadcrumb', 'Utilisateurs')

@section('content')
    <section aria-labelledby="users-title">
        <h1 id="users-title">Utilisateurs de l’organisation</h1>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <h2>Créer un compte</h2>
        <form method="post" action="{{ route('admin.users.store') }}">
            @csrf
            <label for="new-user-name">Nom complet</label>
            <input id="new-user-name" name="name" maxlength="160" required value="{{ old('name') }}">
            @error('name') <p role="alert">{{ $message }}</p> @enderror

            <label for="new-user-email">Adresse e-mail</label>
            <input id="new-user-email" name="email" type="email" maxlength="254" required value="{{ old('email') }}">
            @error('email') <p role="alert">{{ $message }}</p> @enderror

            <label for="new-user-password">Mot de passe temporaire (12 caractères minimum)</label>
            <input id="new-user-password" name="password" type="password" minlength="12" autocomplete="new-password" required>
            <label for="new-user-password-confirmation">Confirmer le mot de passe</label>
            <input id="new-user-password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
            @error('password') <p role="alert">{{ $message }}</p> @enderror

            <fieldset>
                <legend>Rôles à attribuer</legend>
                @foreach ($roles as $role)
                    <label>
                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array((string) $role->id, old('role_ids', []), true))>
                        {{ $role->name }}@if ($role->is_administrator) (administrateur)@endif
                    </label>
                @endforeach
            </fieldset>
            @error('role_ids') <p role="alert">{{ $message }}</p> @enderror
            @error('role_ids.*') <p role="alert">{{ $message }}</p> @enderror
            <button type="submit">Créer le compte</button>
        </form>

        <h2>Comptes existants</h2>
        @foreach ($users as $user)
            <form method="post" action="{{ route('admin.users.update', $user->id) }}">
                @csrf
                @method('PATCH')
                <fieldset>
                    <legend>{{ $user->email }} — {{ $user->is_active ? 'Actif' : 'Désactivé' }}</legend>
                    <label for="name-{{ $user->id }}">Nom</label>
                    <input id="name-{{ $user->id }}" name="name" maxlength="160" required value="{{ $user->name }}">
                    <label for="email-{{ $user->id }}">Adresse e-mail</label>
                    <input id="email-{{ $user->id }}" name="email" type="email" maxlength="254" required value="{{ $user->email }}">
                    <input type="hidden" name="is_active" value="0">
                    <label>
                        <input type="checkbox" name="is_active" value="1" @checked($user->is_active)>
                        Compte actif
                    </label>
                    @foreach ($roles as $role)
                        <label>
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array((string) $role->id, $assignments[$user->id] ?? [], true))>
                            {{ $role->name }}@if ($role->is_administrator) (administrateur)@endif
                        </label>
                    @endforeach
                    @error('name') <p role="alert">{{ $message }}</p> @enderror
                    @error('email') <p role="alert">{{ $message }}</p> @enderror
                    @error('is_active') <p role="alert">{{ $message }}</p> @enderror
                    @error('role_ids') <p role="alert">{{ $message }}</p> @enderror
                    <button type="submit">Enregistrer</button>
                </fieldset>
            </form>
            @if ($user->mfa_enabled_at !== null && $user->id !== auth()->id())
                <form method="post" action="{{ route('admin.users.mfa.reset', $user->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Réinitialiser le facteur MFA de cet utilisateur</button>
                </form>
            @endif
        @endforeach

        @can('base.roles.manage')
            <p><a href="{{ route('admin.roles') }}">Gérer les rôles et permissions</a></p>
        @endcan
    </section>
@endsection
