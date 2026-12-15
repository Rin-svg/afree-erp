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
            <label for="employee-matricule">{{ __('hr::ui.fields.matricule') }}</label>
            <input id="employee-matricule" name="matricule" type="text" maxlength="32" required value="{{ old('matricule', $employee->matricule ?? '') }}" aria-invalid="{{ $errors->has('matricule') ? 'true' : 'false' }}">
            <p class="field-hint">{{ __('hr::ui.form.matricule_hint') }}</p>
            @error('matricule')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-hire-date">{{ __('hr::ui.fields.hire_date') }}</label>
            <input id="employee-hire-date" name="hire_date" type="date" required value="{{ old('hire_date', $employee === null ? '' : substr($employee->hire_date, 0, 10)) }}" aria-invalid="{{ $errors->has('hire_date') ? 'true' : 'false' }}">
            @error('hire_date')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-first-name">{{ __('hr::ui.fields.first_name') }}</label>
            <input id="employee-first-name" name="first_name" type="text" maxlength="120" required value="{{ old('first_name', $employee->first_name ?? '') }}" aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}">
            @error('first_name')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-last-name">{{ __('hr::ui.fields.last_name') }}</label>
            <input id="employee-last-name" name="last_name" type="text" maxlength="120" required value="{{ old('last_name', $employee->last_name ?? '') }}" aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}">
            @error('last_name')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-email">{{ __('hr::ui.fields.email') }}</label>
            <input id="employee-email" name="email" type="email" maxlength="255" value="{{ old('email', $employee->email ?? '') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-phone">{{ __('hr::ui.fields.phone') }}</label>
            <input id="employee-phone" name="phone" type="text" maxlength="50" value="{{ old('phone', $employee->phone ?? '') }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
            @error('phone')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-job-title">{{ __('hr::ui.fields.job_title') }}</label>
            <input id="employee-job-title" name="job_title" type="text" maxlength="120" value="{{ old('job_title', $employee->job_title ?? '') }}" aria-invalid="{{ $errors->has('job_title') ? 'true' : 'false' }}">
            @error('job_title')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-department">{{ __('hr::ui.fields.department') }}</label>
            <input id="employee-department" name="department" type="text" maxlength="120" value="{{ old('department', $employee->department ?? '') }}" aria-invalid="{{ $errors->has('department') ? 'true' : 'false' }}">
            @error('department')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="employee-contract-type">{{ __('hr::ui.fields.contract_type') }}</label>
            <select id="employee-contract-type" name="contract_type" required aria-invalid="{{ $errors->has('contract_type') ? 'true' : 'false' }}">
                @foreach (\Afree\Hr\Domain\ContractType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('contract_type', $employee->contract_type ?? 'cdi') === $type->value)>{{ __('hr::ui.contract_type.'.$type->value) }}</option>
                @endforeach
            </select>
            @error('contract_type')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ __('hr::ui.form.cancel') }}</a>
    </div>
</form>
