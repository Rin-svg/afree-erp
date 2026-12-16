@php($editing = $account !== null)
@php($selectedRoles = old('role_ids', $account['role_ids'] ?? []))

<form class="org-panel" method="post" action="{{ $editing ? route('org.accounts.update', ['user' => $account['id']]) : route('org.accounts.store') }}">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    @if ($errors->any())
        <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
    @endif

    <div class="org-form-grid">
        <div class="org-field">
            <label for="account-name">{{ __('org::ui.accounts.name') }}</label>
            <input id="account-name" name="name" type="text" maxlength="160" required value="{{ old('name', $account['name'] ?? '') }}">
            @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="account-email">{{ __('org::ui.accounts.email') }}</label>
            <input id="account-email" name="email" type="email" maxlength="254" required value="{{ old('email', $account['email'] ?? '') }}">
            @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        @unless ($editing)
            <div class="org-field">
                <label for="account-password">{{ __('org::ui.accounts.password') }}</label>
                <input id="account-password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                <p class="org-field-hint">{{ __('org::ui.accounts.password_hint') }}</p>
                @error('password') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="org-field">
                <label for="account-password-confirmation">{{ __('org::ui.accounts.password_confirmation') }}</label>
                <input id="account-password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
            </div>
        @endunless
    </div>

    @if ($editing)
        <input type="hidden" name="is_active" value="0">
        <label class="org-check">
            <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $account['is_active'] ?? true))>
            {{ __('org::ui.accounts.active_account') }}
        </label>
        @error('is_active') <p class="field-error" role="alert">{{ $message }}</p> @enderror
    @endif

    <fieldset>
        <legend>{{ __('org::ui.accounts.roles') }}</legend>
        @foreach ($roles as $role)
            <label class="org-check">
                <input type="checkbox" name="role_ids[]" value="{{ $role['id'] }}" @checked(in_array($role['id'], is_array($selectedRoles) ? $selectedRoles : [], true))>
                {{ $role['name'] }}@if ($role['is_administrator']) ({{ __('org::ui.accounts.role_administrator') }})@endif
            </label>
        @endforeach
        @error('role_ids') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        @error('role_ids.*') <p class="field-error" role="alert">{{ $message }}</p> @enderror
    </fieldset>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $editing ? __('org::ui.accounts.edit_submit') : __('org::ui.accounts.create_submit') }}</button>
        <a class="button" href="{{ route('org.accounts.index') }}">{{ __('org::ui.common.cancel') }}</a>
    </div>
</form>
