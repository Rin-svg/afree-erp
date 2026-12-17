@php
    $employee = $employee ?? null;
    $departments = $departments ?? [];
    $accounts = $accounts ?? [];
    $display = static fn (string $field): string => (string) old($field, $employee?->{$field} ?? '');
@endphp
<form class="settings-form hr-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('hr'))
        <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
    @endif

    <fieldset class="hr-fieldset">
        <legend>{{ __('hr::ui.form.sections.employment') }}</legend>
        <div class="hr-form-grid">
            <div class="form-field">
                <label for="employee-matricule">{{ __('hr::ui.fields.matricule') }}</label>
                <input id="employee-matricule" name="matricule" type="text" maxlength="32" required value="{{ $display('matricule') }}" aria-invalid="{{ $errors->has('matricule') ? 'true' : 'false' }}">
                <p class="field-hint">{{ __('hr::ui.form.matricule_hint') }}</p>
                @error('matricule')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-hire-date">{{ __('hr::ui.fields.hire_date') }}</label>
                <input id="employee-hire-date" name="hire_date" type="date" required value="{{ old('hire_date', $employee?->hire_date !== null ? substr((string) $employee->hire_date, 0, 10) : '') }}" aria-invalid="{{ $errors->has('hire_date') ? 'true' : 'false' }}">
                @error('hire_date')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-job-title">{{ __('hr::ui.fields.job_title') }}</label>
                <input id="employee-job-title" name="job_title" type="text" maxlength="120" value="{{ $display('job_title') }}" aria-invalid="{{ $errors->has('job_title') ? 'true' : 'false' }}">
                @error('job_title')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-department">{{ __('hr::ui.fields.department') }}</label>
                <input id="employee-department" name="department" type="text" maxlength="120" value="{{ $display('department') }}" aria-invalid="{{ $errors->has('department') ? 'true' : 'false' }}">
                @error('department')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            @if ($departments !== [])
                <div class="form-field">
                    <label for="employee-department-id">{{ __('hr::ui.fields.department_org') }}</label>
                    <select id="employee-department-id" name="department_id" aria-invalid="{{ $errors->has('department_id') ? 'true' : 'false' }}">
                        <option value="">{{ __('hr::ui.fields.department_org_none') }}</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department['id'] }}" @selected(old('department_id', $employee?->department_id) === $department['id'])>{{ $department['code'] }} — {{ $department['name'] }}</option>
                        @endforeach
                    </select>
                    @error('department_id')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endif
            <div class="form-field">
                <label for="employee-contract-type">{{ __('hr::ui.fields.contract_type') }}</label>
                <select id="employee-contract-type" name="contract_type" required aria-invalid="{{ $errors->has('contract_type') ? 'true' : 'false' }}">
                    @foreach (\Afree\Hr\Domain\ContractType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('contract_type', $employee?->contract_type ?? 'cdi') === $type->value)>{{ __('hr::ui.contract_type.'.$type->value) }}</option>
                    @endforeach
                </select>
                @error('contract_type')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="hr-fieldset">
        <legend>{{ __('hr::ui.form.sections.personal') }}</legend>
        <div class="hr-form-grid">
            <div class="form-field">
                <label for="employee-first-name">{{ __('hr::ui.fields.first_name') }}</label>
                <input id="employee-first-name" name="first_name" type="text" maxlength="120" required value="{{ $display('first_name') }}" aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}">
                @error('first_name')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-last-name">{{ __('hr::ui.fields.last_name') }}</label>
                <input id="employee-last-name" name="last_name" type="text" maxlength="120" required value="{{ $display('last_name') }}" aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}">
                @error('last_name')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-email">{{ __('hr::ui.fields.email') }}</label>
                <input id="employee-email" name="email" type="email" maxlength="255" value="{{ $display('email') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                @error('email')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-phone">{{ __('hr::ui.fields.phone') }}</label>
                <input id="employee-phone" name="phone" type="text" maxlength="50" value="{{ $display('phone') }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                @error('phone')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-birth-date">{{ __('hr::ui.fields.birth_date') }}</label>
                <input id="employee-birth-date" name="birth_date" type="date" value="{{ old('birth_date', $employee?->birth_date !== null ? substr((string) $employee->birth_date, 0, 10) : '') }}">
                @error('birth_date')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-birth-place">{{ __('hr::ui.fields.birth_place') }}</label>
                <input id="employee-birth-place" name="birth_place" type="text" maxlength="120" value="{{ $display('birth_place') }}">
                @error('birth_place')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-gender">{{ __('hr::ui.fields.gender') }}</label>
                <select id="employee-gender" name="gender">
                    <option value="">{{ __('hr::ui.common.none') }}</option>
                    @foreach (\Afree\Hr\Domain\Gender::cases() as $gender)
                        <option value="{{ $gender->value }}" @selected(old('gender', $employee?->gender) === $gender->value)>{{ __('hr::ui.gender.'.$gender->value) }}</option>
                    @endforeach
                </select>
                @error('gender')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-nationality">{{ __('hr::ui.fields.nationality') }}</label>
                <input id="employee-nationality" name="nationality" type="text" maxlength="80" value="{{ $display('nationality') }}">
                @error('nationality')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field form-field-full">
                <label for="employee-address">{{ __('hr::ui.fields.address') }}</label>
                <input id="employee-address" name="address" type="text" maxlength="255" value="{{ $display('address') }}">
                @error('address')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-city">{{ __('hr::ui.fields.city') }}</label>
                <input id="employee-city" name="city" type="text" maxlength="120" value="{{ $display('city') }}">
                @error('city')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-country">{{ __('hr::ui.fields.country') }}</label>
                <input id="employee-country" name="country" type="text" maxlength="80" value="{{ $display('country') }}">
                @error('country')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="hr-fieldset">
        <legend>{{ __('hr::ui.form.sections.family') }}</legend>
        <div class="hr-form-grid">
            <div class="form-field">
                <label for="employee-marital-status">{{ __('hr::ui.fields.marital_status') }}</label>
                <select id="employee-marital-status" name="marital_status">
                    <option value="">{{ __('hr::ui.common.none') }}</option>
                    @foreach (\Afree\Hr\Domain\MaritalStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(old('marital_status', $employee?->marital_status) === $status->value)>{{ __('hr::ui.marital_status.'.$status->value) }}</option>
                    @endforeach
                </select>
                @error('marital_status')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-spouse-name">{{ __('hr::ui.fields.spouse_name') }}</label>
                <input id="employee-spouse-name" name="spouse_name" type="text" maxlength="160" value="{{ $display('spouse_name') }}">
                @error('spouse_name')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-spouse-phone">{{ __('hr::ui.fields.spouse_phone') }}</label>
                <input id="employee-spouse-phone" name="spouse_phone" type="text" maxlength="50" value="{{ $display('spouse_phone') }}">
                @error('spouse_phone')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="hr-fieldset">
        <legend>{{ __('hr::ui.form.sections.health') }}</legend>
        <div class="hr-form-grid">
            <div class="form-field">
                <label for="employee-blood-group">{{ __('hr::ui.fields.blood_group') }}</label>
                <select id="employee-blood-group" name="blood_group">
                    <option value="">{{ __('hr::ui.common.none') }}</option>
                    @foreach (\Afree\Hr\Domain\BloodType::cases() as $blood)
                        <option value="{{ $blood->value }}" @selected(old('blood_group', $employee?->blood_group) === $blood->value)>{{ $blood->value }}</option>
                    @endforeach
                </select>
                @error('blood_group')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-health-insurance-number">{{ __('hr::ui.fields.health_insurance_number') }}</label>
                <input id="employee-health-insurance-number" name="health_insurance_number" type="text" maxlength="64" value="{{ $display('health_insurance_number') }}">
                @error('health_insurance_number')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field form-field-full">
                <label for="employee-allergies">{{ __('hr::ui.fields.allergies') }}</label>
                <textarea id="employee-allergies" name="allergies" rows="2" maxlength="5000">{{ $display('allergies') }}</textarea>
                @error('allergies')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field form-field-full">
                <label for="employee-chronic-conditions">{{ __('hr::ui.fields.chronic_conditions') }}</label>
                <textarea id="employee-chronic-conditions" name="chronic_conditions" rows="2" maxlength="5000">{{ $display('chronic_conditions') }}</textarea>
                @error('chronic_conditions')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-disability">{{ __('hr::ui.fields.disability') }}</label>
                <input id="employee-disability" name="disability" type="text" maxlength="255" value="{{ $display('disability') }}">
                @error('disability')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-last-medical-checkup-date">{{ __('hr::ui.fields.last_medical_checkup_date') }}</label>
                <input id="employee-last-medical-checkup-date" name="last_medical_checkup_date" type="date" value="{{ old('last_medical_checkup_date', $employee?->last_medical_checkup_date !== null ? substr((string) $employee->last_medical_checkup_date, 0, 10) : '') }}">
                @error('last_medical_checkup_date')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field form-field-full">
                <label for="employee-medical-notes">{{ __('hr::ui.fields.medical_notes') }}</label>
                <textarea id="employee-medical-notes" name="medical_notes" rows="2" maxlength="5000">{{ $display('medical_notes') }}</textarea>
                @error('medical_notes')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-emergency-name">{{ __('hr::ui.fields.emergency_contact_name') }}</label>
                <input id="employee-emergency-name" name="emergency_contact_name" type="text" maxlength="160" value="{{ $display('emergency_contact_name') }}">
                @error('emergency_contact_name')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-emergency-phone">{{ __('hr::ui.fields.emergency_contact_phone') }}</label>
                <input id="employee-emergency-phone" name="emergency_contact_phone" type="text" maxlength="50" value="{{ $display('emergency_contact_phone') }}">
                @error('emergency_contact_phone')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-emergency-relation">{{ __('hr::ui.fields.emergency_contact_relation') }}</label>
                <input id="employee-emergency-relation" name="emergency_contact_relation" type="text" maxlength="80" value="{{ $display('emergency_contact_relation') }}">
                @error('emergency_contact_relation')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-doctor-name">{{ __('hr::ui.fields.doctor_name') }}</label>
                <input id="employee-doctor-name" name="doctor_name" type="text" maxlength="160" value="{{ $display('doctor_name') }}">
                @error('doctor_name')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="employee-doctor-phone">{{ __('hr::ui.fields.doctor_phone') }}</label>
                <input id="employee-doctor-phone" name="doctor_phone" type="text" maxlength="50" value="{{ $display('doctor_phone') }}">
                @error('doctor_phone')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="hr-fieldset">
        <legend>{{ __('hr::ui.form.sections.account') }}</legend>
        <div class="hr-form-grid">
            <div class="form-field form-field-full">
                <label for="employee-user-id">{{ __('hr::ui.fields.user_account') }}</label>
                <select id="employee-user-id" name="user_id" aria-invalid="{{ $errors->has('user_id') ? 'true' : 'false' }}">
                    <option value="">{{ __('hr::ui.fields.user_account_none') }}</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account['id'] }}" @selected(old('user_id', $employee?->user_id) === $account['id'])>{{ $account['name'] }} ({{ $account['email'] }})</option>
                    @endforeach
                </select>
                @error('user_id')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ __('hr::ui.form.cancel') }}</a>
    </div>
</form>
