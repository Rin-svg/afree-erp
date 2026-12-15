@extends('layouts.app')

@section('title', __('ui.users.title').' | Afree-ERP')
@section('breadcrumb', __('ui.nav.users'))

@section('content')
    <section class="page-section" aria-labelledby="users-title">
        <header class="page-heading">
            <h1 id="users-title">{{ __('ui.users.title') }}</h1>
        </header>
        @if (session('status'))
            <p class="notice notice-success" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="notice notice-error" role="alert">{{ __('ui.common.errors') }}</p>
        @endif

        <section class="panel settings-form" aria-labelledby="create-user-title">
            <h2 id="create-user-title">{{ __('ui.users.create_title') }}</h2>
            <form method="post" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="form-field">
                    <label for="new-user-name">{{ __('ui.users.name') }}</label>
                    <input id="new-user-name" name="name" maxlength="160" required value="{{ old('name') }}" @if ($errors->has('name')) aria-invalid="true" aria-describedby="new-user-name-error" @endif>
                    @error('name') <p class="field-error" id="new-user-name-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="new-user-email">{{ __('ui.users.email') }}</label>
                    <input id="new-user-email" name="email" type="email" maxlength="254" required value="{{ old('email') }}" @if ($errors->has('email')) aria-invalid="true" aria-describedby="new-user-email-error" @endif>
                    @error('email') <p class="field-error" id="new-user-email-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="new-user-password">{{ __('ui.users.temporary_password') }}</label>
                    <input id="new-user-password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <div class="form-field">
                    <label for="new-user-password-confirmation">{{ __('ui.users.confirm_password') }}</label>
                    <input id="new-user-password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                    @error('password') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <fieldset>
                    <legend>{{ __('ui.users.roles') }}</legend>
                    @foreach ($roles as $role)
                        <label>
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array((string) $role->id, old('role_ids', []), true))>
                            {{ $role->name }}@if ($role->is_administrator) ({{ __('ui.users.administrator') }})@endif
                        </label>
                    @endforeach
                </fieldset>
                @error('role_ids') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                @error('role_ids.*') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('ui.users.create') }}</button>
                </div>
            </form>
        </section>

        <section class="page-section" aria-labelledby="existing-users-title">
            <h2 id="existing-users-title">{{ __('ui.users.existing') }}</h2>
            @foreach ($users as $user)
                <section class="panel settings-form" aria-labelledby="user-{{ $user->id }}-title">
                    <h2 id="user-{{ $user->id }}-title">{{ $user->email }} — {{ $user->is_active ? __('ui.users.active') : __('ui.users.disabled') }}</h2>
                    <form method="post" action="{{ route('admin.users.update', $user->id) }}">
                        @csrf
                        @method('PATCH')
                        <div class="form-field">
                            <label for="name-{{ $user->id }}">{{ __('ui.users.name') }}</label>
                            <input id="name-{{ $user->id }}" name="name" maxlength="160" required value="{{ $user->name }}">
                        </div>
                        <div class="form-field">
                            <label for="email-{{ $user->id }}">{{ __('ui.users.email') }}</label>
                            <input id="email-{{ $user->id }}" name="email" type="email" maxlength="254" required value="{{ $user->email }}">
                        </div>
                        <input type="hidden" name="is_active" value="0">
                        <label>
                            <input type="checkbox" name="is_active" value="1" @checked($user->is_active)>
                            {{ __('ui.users.account_active') }}
                        </label>
                        <fieldset>
                            <legend>{{ __('ui.users.roles') }}</legend>
                            @foreach ($roles as $role)
                                <label>
                                    <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array((string) $role->id, $assignments[$user->id] ?? [], true))>
                                    {{ $role->name }}@if ($role->is_administrator) ({{ __('ui.users.administrator') }})@endif
                                </label>
                            @endforeach
                        </fieldset>
                        @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        @error('is_active') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        @error('role_ids') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('ui.users.save') }}</button>
                        </div>
                    </form>
                    @if ($user->mfa_enabled_at !== null && $user->id !== auth()->id())
                        <form method="post" action="{{ route('admin.users.mfa.reset', $user->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit">{{ __('ui.users.reset_mfa') }}</button>
                        </form>
                    @endif
                </section>
            @endforeach
        </section>

        @can('base.roles.manage')
            <p><a class="module-link" href="{{ route('admin.roles') }}">{{ __('ui.users.manage_roles') }}</a></p>
        @endcan
    </section>
@endsection
