@extends('layouts.app')

@section('title', __('hr::ui.leaves.create_title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leaves.create_title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-leave-create-title">
        <header class="page-heading">
            <h1 id="hr-leave-create-title">{{ __('hr::ui.leaves.create_heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.leaves.create_description') }}</p>
        </header>

        @if ($errors->has('hr'))
            <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
        @endif

        <form class="settings-form" method="post" action="{{ route('hr.leaves.store') }}">
            @csrf

            <div class="form-field">
                <label for="leave-employee-id">{{ __('hr::ui.leaves.form_employee') }}</label>
                <select id="leave-employee-id" name="employee_id" required aria-invalid="{{ $errors->has('employee_id') ? 'true' : 'false' }}">
                    <option value="">{{ __('hr::ui.leaves.choose_employee') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('employee_id') === $employee->id)>{{ $employee->fullName() }} ({{ $employee->matricule }})</option>
                    @endforeach
                </select>
                @error('employee_id')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="leave-type-id">{{ __('hr::ui.leaves.form_leave_type') }}</label>
                <select id="leave-type-id" name="leave_type_id" required aria-invalid="{{ $errors->has('leave_type_id') ? 'true' : 'false' }}">
                    <option value="">{{ __('hr::ui.leaves.choose_leave_type') }}</option>
                    @foreach ($leaveTypes as $leaveType)
                        <option value="{{ $leaveType->id }}" @selected(old('leave_type_id') === $leaveType->id)>{{ $leaveType->name }}</option>
                    @endforeach
                </select>
                @error('leave_type_id')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="leave-start-date">{{ __('hr::ui.leaves.start_date') }}</label>
                <input id="leave-start-date" name="start_date" type="date" required value="{{ old('start_date') }}" aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}">
                @error('start_date')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="leave-end-date">{{ __('hr::ui.leaves.end_date') }}</label>
                <input id="leave-end-date" name="end_date" type="date" required value="{{ old('end_date') }}" aria-invalid="{{ $errors->has('end_date') ? 'true' : 'false' }}">
                @error('end_date')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="leave-reason">{{ __('hr::ui.leaves.form_reason') }}</label>
                <textarea id="leave-reason" name="reason" maxlength="500">{{ old('reason') }}</textarea>
                @error('reason')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <button class="button button-primary" type="submit">{{ __('hr::ui.leaves.create_submit') }}</button>
                <a class="button" href="{{ route('hr.leaves.index') }}">{{ __('hr::ui.leaves.cancel') }}</a>
            </div>
        </form>
    </section>
@endsection
