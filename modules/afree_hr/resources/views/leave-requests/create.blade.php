@extends('layouts.app')

@section('title', __('hr::ui.leave_requests.create_title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_requests.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-leave-request-create-title">
            <header class="page-heading">
                <h1 id="hr-leave-request-create-title">{{ __('hr::ui.leave_requests.create_heading') }}</h1>
                <p class="page-description">{{ __('hr::ui.leave_requests.create_description') }}</p>
            </header>

            @include('hr::_nav')

            @if ($employees->isEmpty())
                <p class="notice">{{ __('hr::ui.leave_requests.no_employees') }}</p>
            @elseif ($leaveTypes->isEmpty())
                <p class="notice">{{ __('hr::ui.leave_requests.no_leave_types') }}</p>
            @else
                <form class="settings-form hr-form" method="post" action="{{ route('hr.leave-requests.store') }}">
                    @csrf

                    @if ($errors->has('hr'))
                        <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
                    @endif

                    <div class="hr-form-grid">
                        <div class="form-field">
                            <label for="leave-request-employee">{{ __('hr::ui.leave_requests.employee') }}</label>
                            <select id="leave-request-employee" name="employee_id" required aria-invalid="{{ $errors->has('employee_id') ? 'true' : 'false' }}">
                                <option value="">{{ __('hr::ui.leave_requests.select_employee') }}</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('employee_id', $selectedEmployee) === $employee->id)>{{ $employee->fullName() }} ({{ $employee->matricule }})</option>
                                @endforeach
                            </select>
                            @error('employee_id')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="leave-request-type">{{ __('hr::ui.leave_requests.type') }}</label>
                            <select id="leave-request-type" name="leave_type_id" required aria-invalid="{{ $errors->has('leave_type_id') ? 'true' : 'false' }}">
                                <option value="">{{ __('hr::ui.leave_requests.select_leave_type') }}</option>
                                @foreach ($leaveTypes as $leaveType)
                                    <option value="{{ $leaveType->id }}" @selected(old('leave_type_id') === $leaveType->id)>{{ $leaveType->name }}</option>
                                @endforeach
                            </select>
                            @error('leave_type_id')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="leave-request-start">{{ __('hr::ui.leave_requests.start_date') }}</label>
                            <input id="leave-request-start" name="start_date" type="date" required value="{{ old('start_date') }}" aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}">
                            @error('start_date')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="leave-request-end">{{ __('hr::ui.leave_requests.end_date') }}</label>
                            <input id="leave-request-end" name="end_date" type="date" required value="{{ old('end_date') }}" aria-invalid="{{ $errors->has('end_date') ? 'true' : 'false' }}">
                            @error('end_date')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field form-field-full">
                            <label for="leave-request-reason">{{ __('hr::ui.leave_requests.reason') }}</label>
                            <textarea id="leave-request-reason" name="reason" rows="3" maxlength="500">{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="button button-primary" type="submit">{{ __('hr::ui.leave_requests.submit') }}</button>
                        <a class="button" href="{{ route('hr.leave-requests.index') }}">{{ __('hr::ui.common.cancel') }}</a>
                    </div>
                </form>
            @endif
        </section>
    </div>
@endsection
