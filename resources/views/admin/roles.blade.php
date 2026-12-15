@extends('layouts.app')

@section('title', __('ui.roles.title').' | Afree-ERP')
@section('breadcrumb', __('ui.nav.roles'))

@section('content')
    @php($permissionLabels = __('ui.permissions'))
    <section class="page-section" aria-labelledby="roles-title">
        <header class="page-heading">
            <h1 id="roles-title">{{ __('ui.roles.title') }}</h1>
        </header>
        @if (session('status'))
            <p class="notice notice-success" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="notice notice-error" role="alert">{{ __('ui.common.errors') }}</p>
        @endif

        <section class="panel settings-form" aria-labelledby="create-role-title">
            <h2 id="create-role-title">{{ __('ui.roles.create_title') }}</h2>
            <form method="post" action="{{ route('admin.roles.store') }}">
                @csrf
                <div class="form-field">
                    <label for="role-code">{{ __('ui.roles.code') }}</label>
                    <input id="role-code" name="code" pattern="[a-z][a-z0-9_]{1,63}" maxlength="64" required value="{{ old('code') }}" @if ($errors->has('code')) aria-invalid="true" aria-describedby="role-code-error" @endif>
                    @error('code') <p class="field-error" id="role-code-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="role-name">{{ __('ui.roles.name') }}</label>
                    <input id="role-name" name="name" maxlength="120" required value="{{ old('name') }}" @if ($errors->has('name')) aria-invalid="true" aria-describedby="role-name-error" @endif>
                    @error('name') <p class="field-error" id="role-name-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <fieldset>
                    <legend>{{ __('ui.roles.permissions') }}</legend>
                    @foreach ($permissions as $permission)
                        <label>
                            <input type="checkbox" name="permissions[]" value="{{ $permission->code }}" @checked(in_array($permission->code, old('permissions', []), true))>
                            {{ $permissionLabels[$permission->code] ?? $permission->label }}
                            <code>{{ $permission->code }}</code>
                        </label>
                    @endforeach
                </fieldset>
                @error('permissions') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                @error('permissions.*') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('ui.roles.create') }}</button>
                </div>
            </form>
        </section>

        <section class="page-section" aria-labelledby="existing-roles-title">
            <h2 id="existing-roles-title">{{ __('ui.roles.existing') }}</h2>
            @foreach ($roles as $role)
                <section class="panel settings-form" aria-labelledby="role-{{ $role->id }}-title">
                    <h2 id="role-{{ $role->id }}-title">{{ $role->name }} ({{ $role->code }})</h2>
                    @if ($role->is_administrator)
                        <p>{{ __('ui.roles.administrator_description') }}</p>
                    @else
                        <form method="post" action="{{ route('admin.roles.update', $role->id) }}">
                            @csrf
                            @method('PATCH')
                            <fieldset>
                                <legend>{{ __('ui.roles.permissions') }}</legend>
                                @foreach ($permissions as $permission)
                                    <label>
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->code }}" @checked(in_array($permission->code, $grants[$role->id] ?? [], true))>
                                        {{ $permissionLabels[$permission->code] ?? $permission->label }}
                                        <code>{{ $permission->code }}</code>
                                    </label>
                                @endforeach
                            </fieldset>
                            @error('permissions') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            @error('permissions.*') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('ui.roles.update') }}</button>
                            </div>
                        </form>
                    @endif
                </section>
            @endforeach
        </section>
        <p><a class="module-link" href="{{ route('admin.users') }}">{{ __('ui.roles.back_users') }}</a></p>
    </section>
@endsection
