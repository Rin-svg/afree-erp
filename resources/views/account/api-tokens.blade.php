@extends('layouts.app')

@section('title', __('ui.tokens.title').' | Afree-ERP')
@section('breadcrumb', __('ui.tokens.title'))

@section('content')
    @php($permissionLabels = __('ui.permissions'))
    <section class="page-section" aria-labelledby="tokens-title">
        <header class="page-heading">
            <h1 id="tokens-title">{{ __('ui.tokens.title') }}</h1>
            <p class="page-description">{{ __('ui.tokens.description', ['days' => $defaultExpirationDays]) }}</p>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="notice notice-error" role="alert">{{ __('ui.common.errors') }}</p>
        @endif

        <section class="panel settings-form" aria-labelledby="create-token-title">
            <h2 id="create-token-title">{{ __('ui.tokens.create_title') }}</h2>
            <form method="post" action="{{ route('account.api-tokens.store') }}">
                @csrf
                <div class="form-field">
                    <label for="token-name">{{ __('ui.tokens.name') }}</label>
                    <input id="token-name" name="name" maxlength="255" required value="{{ old('name') }}" @if ($errors->has('name')) aria-invalid="true" aria-describedby="token-name-error" @endif>
                    @error('name') <p class="field-error" id="token-name-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="token-expiration">{{ __('ui.tokens.expiration', ['max' => $maximumExpirationDays]) }}</label>
                    <input id="token-expiration" name="expires_in_days" type="number" min="1" max="{{ $maximumExpirationDays }}" value="{{ old('expires_in_days', $defaultExpirationDays) }}" required @if ($errors->has('expires_in_days')) aria-invalid="true" aria-describedby="token-expiration-error" @endif>
                    @error('expires_in_days') <p class="field-error" id="token-expiration-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <fieldset>
                    <legend>{{ __('ui.tokens.permissions') }}</legend>
                    @forelse ($permissions as $permission)
                        <label>
                            <input type="checkbox" name="abilities[]" value="{{ $permission }}" @checked(in_array($permission, old('abilities', []), true))>
                            {{ $permissionLabels[$permission] ?? $permission }}
                        </label>
                    @empty
                        <p>{{ __('ui.tokens.none_allowed') }}</p>
                    @endforelse
                </fieldset>
                @error('abilities') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                @error('abilities.*') <p class="field-error" role="alert">{{ $message }}</p> @enderror

                <div class="form-actions">
                    <button class="button button-primary" type="submit" @disabled($permissions->isEmpty())>{{ __('ui.tokens.create') }}</button>
                </div>
            </form>
        </section>

        <section class="panel settings-form" aria-labelledby="active-tokens-title">
            <h2 id="active-tokens-title">{{ __('ui.tokens.active') }}</h2>
            @if ($tokens->isEmpty())
                <p>{{ __('ui.tokens.empty') }}</p>
            @else
                <div class="table-scroll" tabindex="0" role="region" aria-label="{{ __('ui.tokens.active') }}">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('ui.tokens.name') }}</th>
                                <th scope="col">{{ __('ui.tokens.created') }}</th>
                                <th scope="col">{{ __('ui.tokens.last_used') }}</th>
                                <th scope="col">{{ __('ui.tokens.expires') }}</th>
                                <th scope="col">{{ __('ui.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tokens as $token)
                                <tr>
                                    <td>{{ $token->name }}</td>
                                    <td>{{ $token->created_at?->toDateTimeString() }}</td>
                                    <td>{{ $token->last_used_at?->toDateTimeString() ?? __('ui.common.never') }}</td>
                                    <td>{{ $token->expires_at?->toDateTimeString() }}</td>
                                    <td>
                                        <form method="post" action="{{ route('account.api-tokens.destroy', $token->getKey()) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">{{ __('ui.tokens.revoke') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </section>
@endsection
