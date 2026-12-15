<form class="settings-form hr-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('hr'))
        <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
    @endif

    <div class="hr-form-grid">
        <div class="form-field">
            <label for="leave-type-code">{{ __('hr::ui.leave_types.code') }}</label>
            <input id="leave-type-code" name="code" type="text" maxlength="32" required value="{{ old('code', $leaveType->code ?? '') }}" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}">
            @error('code')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="leave-type-name">{{ __('hr::ui.leave_types.name') }}</label>
            <input id="leave-type-name" name="name" type="text" maxlength="120" required value="{{ old('name', $leaveType->name ?? '') }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
            @error('name')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="leave-type-allowance">{{ __('hr::ui.leave_types.annual_allowance') }}</label>
            <input id="leave-type-allowance" name="annual_allowance" type="number" min="0" max="366" step="0.5" value="{{ old('annual_allowance', $leaveType->annual_allowance ?? '') }}" aria-invalid="{{ $errors->has('annual_allowance') ? 'true' : 'false' }}">
            <p class="field-hint">{{ __('hr::ui.leave_types.allowance_hint') }}</p>
            @error('annual_allowance')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label class="hr-check">
                <input type="hidden" name="is_paid" value="0">
                <input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', $leaveType->is_paid ?? true))>
                <span>{{ __('hr::ui.leave_types.is_paid') }}</span>
            </label>
            <label class="hr-check">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $leaveType->is_active ?? true))>
                <span>{{ __('hr::ui.leave_types.is_active') }}</span>
            </label>
        </div>
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ route('hr.leave-types.index') }}">{{ __('hr::ui.common.cancel') }}</a>
    </div>
</form>
