@extends('layouts.app')

@section('title', 'Administration des rôles | Afree-ERP')
@section('breadcrumb', 'Rôles')

@section('content')
    <section aria-labelledby="roles-title">
        <h1 id="roles-title">Rôles et permissions</h1>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <h2>Créer un rôle</h2>
        <form method="post" action="{{ route('admin.roles.store') }}">
            @csrf
            <label for="role-code">Code (minuscules, chiffres et soulignements)</label>
            <input id="role-code" name="code" pattern="[a-z][a-z0-9_]{1,63}" maxlength="64" required value="{{ old('code') }}">
            @error('code') <p role="alert">{{ $message }}</p> @enderror
            <label for="role-name">Nom</label>
            <input id="role-name" name="name" maxlength="120" required value="{{ old('name') }}">
            @error('name') <p role="alert">{{ $message }}</p> @enderror
            <fieldset>
                <legend>Permissions</legend>
                @foreach ($permissions as $permission)
                    <label>
                        <input type="checkbox" name="permissions[]" value="{{ $permission->code }}" @checked(in_array($permission->code, old('permissions', []), true))>
                        {{ $permission->code }} — {{ $permission->label }}
                    </label>
                @endforeach
            </fieldset>
            @error('permissions') <p role="alert">{{ $message }}</p> @enderror
            @error('permissions.*') <p role="alert">{{ $message }}</p> @enderror
            <button type="submit">Créer le rôle</button>
        </form>

        <h2>Rôles existants</h2>
        @foreach ($roles as $role)
            <form method="post" action="{{ route('admin.roles.update', $role->id) }}">
                @csrf
                @method('PATCH')
                <fieldset>
                    <legend>{{ $role->name }} ({{ $role->code }})</legend>
                    @if ($role->is_administrator)
                        <p>Le rôle administrateur intégré accorde les permissions de l’organisation et ne peut pas être modifié ici.</p>
                    @else
                        @foreach ($permissions as $permission)
                            <label>
                                <input type="checkbox" name="permissions[]" value="{{ $permission->code }}" @checked(in_array($permission->code, $grants[$role->id] ?? [], true))>
                                {{ $permission->code }} — {{ $permission->label }}
                            </label>
                        @endforeach
                        @error('permissions') <p role="alert">{{ $message }}</p> @enderror
                        @error('permissions.*') <p role="alert">{{ $message }}</p> @enderror
                        <button type="submit">Mettre à jour les permissions</button>
                    @endif
                </fieldset>
            </form>
        @endforeach
        <p><a href="{{ route('admin.users') }}">Retour aux utilisateurs</a></p>
    </section>
@endsection
