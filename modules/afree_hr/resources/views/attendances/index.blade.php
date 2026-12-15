@extends('layouts.app')

@section('title', __('hr::ui.attendances.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.attendances.title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-attendances-title">
        <header class="page-heading">
            <h1 id="hr-attendances-title">{{ __('hr::ui.attendances.heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.attendances.description') }}</p>
            <div class="form-actions">
                <a class="button" href="{{ route('hr.index') }}">{{ __('hr::ui.common.back_employees') }}</a>
            </div>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->has('hr'))
            <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
        @endif

        <form method="get" action="{{ route('hr.attendances.index') }}">
            <div class="form-field">
                <label for="attendance-filter-employee">{{ __('hr::ui.attendances.filter_employee') }}</label>
                <select id="attendance-filter-employee" name="employee_id">
                    <option value="">{{ __('hr::ui.attendances.all_employees') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected($filters['employee_id'] === $employee->id)>{{ $employee->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="attendance-filter-from">{{ __('hr::ui.attendances.from') }}</label>
                <input id="attendance-filter-from" name="from" type="date" value="{{ $filters['from'] }}">
            </div>
            <div class="form-field">
                <label for="attendance-filter-to">{{ __('hr::ui.attendances.to') }}</label>
                <input id="attendance-filter-to" name="to" type="date" value="{{ $filters['to'] }}">
            </div>
            <div class="form-actions">
                <button type="submit" class="button button-primary">{{ __('hr::ui.common.apply') }}</button>
                <a class="button" href="{{ route('hr.attendances.index') }}">{{ __('hr::ui.common.reset') }}</a>
            </div>
        </form>

        @if ($abilities['attendance_manage'])
            <h2>{{ __('hr::ui.attendances.record_title') }}</h2>
            <p class="field-hint">{{ __('hr::ui.attendances.record_description') }}</p>
            <form method="post" action="{{ route('hr.attendances.store') }}">
                @csrf
                <div class="form-field">
                    <label for="attendance-employee">{{ __('hr::ui.attendances.employee') }}</label>
                    <select id="attendance-employee" name="employee_id" required aria-invalid="{{ $errors->has('employee_id') ? 'true' : 'false' }}">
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
                    <label for="attendance-date">{{ __('hr::ui.attendances.date') }}</label>
                    <input id="attendance-date" name="work_date" type="date" required value="{{ old('work_date', now()->toDateString()) }}" aria-invalid="{{ $errors->has('work_date') ? 'true' : 'false' }}">
                    @error('work_date')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="form-field">
                    <label for="attendance-status">{{ __('hr::ui.attendances.status') }}</label>
                    <select id="attendance-status" name="status" required aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                        @foreach (\Afree\Hr\Domain\AttendanceStatus::values() as $attendanceStatus)
                            <option value="{{ $attendanceStatus }}" @selected(old('status', 'present') === $attendanceStatus)>{{ __('hr::ui.attendance_status.'.$attendanceStatus) }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="form-field">
                    <label for="attendance-check-in">{{ __('hr::ui.attendances.check_in') }}</label>
                    <input id="attendance-check-in" name="check_in" type="time" value="{{ old('check_in') }}" aria-invalid="{{ $errors->has('check_in') ? 'true' : 'false' }}">
                    @error('check_in')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="form-field">
                    <label for="attendance-check-out">{{ __('hr::ui.attendances.check_out') }}</label>
                    <input id="attendance-check-out" name="check_out" type="time" value="{{ old('check_out') }}" aria-invalid="{{ $errors->has('check_out') ? 'true' : 'false' }}">
                    @error('check_out')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="form-field">
                    <label for="attendance-note">{{ __('hr::ui.attendances.note') }}</label>
                    <input id="attendance-note" name="note" type="text" maxlength="255" value="{{ old('note') }}" aria-invalid="{{ $errors->has('note') ? 'true' : 'false' }}">
                    @error('note')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('hr::ui.attendances.submit') }}</button>
                </div>
            </form>
        @endif

        <h2>{{ __('hr::ui.attendances.title') }}</h2>
        @if ($attendances->isEmpty())
            <p>{{ __('hr::ui.attendances.empty') }}</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('hr::ui.attendances.date') }}</th>
                            <th scope="col">{{ __('hr::ui.attendances.employee') }}</th>
                            <th scope="col">{{ __('hr::ui.attendances.status') }}</th>
                            <th scope="col">{{ __('hr::ui.attendances.check_in') }}</th>
                            <th scope="col">{{ __('hr::ui.attendances.check_out') }}</th>
                            <th scope="col">{{ __('hr::ui.attendances.hours') }}</th>
                            <th scope="col">{{ __('hr::ui.attendances.note') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            <tr>
                                <td>{{ substr($attendance->work_date, 0, 10) }}</td>
                                <td>{{ $employeeNames[$attendance->employee_id] ?? $attendance->employee_id }}</td>
                                <td>{{ __('hr::ui.attendance_status.'.$attendance->status) }}</td>
                                <td>{{ $attendance->check_in ?? '—' }}</td>
                                <td>{{ $attendance->check_out ?? '—' }}</td>
                                <td>{{ number_format($attendance->workedMinutes() / 60, 2, '.', '') }}</td>
                                <td>{{ $attendance->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $attendances->links() }}
        @endif
    </section>
@endsection
