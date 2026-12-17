@extends('layouts.app')

@section('title', __('hr::ui.attendances.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.attendances.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-attendances-title">
            <header class="page-heading">
                <h1 id="hr-attendances-title">{{ __('hr::ui.attendances.heading') }}</h1>
                <p class="page-description">{{ __('hr::ui.attendances.description') }}</p>
            </header>

            @include('hr::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('hr'))
                <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
            @endif

            <form class="hr-filters" method="get" action="{{ route('hr.attendances.index') }}">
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
                <div class="form-field">
                    <button class="button button-primary" type="submit">{{ __('hr::ui.attendances.filter') }}</button>
                </div>
                <div class="form-field">
                    <a class="button" href="{{ route('hr.attendances.index') }}">{{ __('hr::ui.attendances.reset') }}</a>
                </div>
            </form>

            @if ($attendances->isEmpty())
                <p>{{ __('hr::ui.attendances.empty') }}</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hr::ui.attendances.employee') }}</th>
                                <th scope="col">{{ __('hr::ui.attendances.date') }}</th>
                                <th scope="col">{{ __('hr::ui.attendances.status') }}</th>
                                <th scope="col">{{ __('hr::ui.attendances.hours') }}</th>
                                <th scope="col">{{ __('hr::ui.attendances.note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendances as $attendance)
                                @php($minutes = $attendance->workedMinutes())
                                <tr>
                                    <td>{{ $employeeNames[$attendance->employee_id] ?? $attendance->employee_id }}</td>
                                    <td>{{ substr($attendance->work_date, 0, 10) }}</td>
                                    <td>
                                        <span class="hr-badge hr-badge-{{ $attendance->status }}">{{ __('hr::ui.attendance_status.'.$attendance->status) }}</span>
                                    </td>
                                    <td>
                                        @if ($minutes > 0)
                                            {{ intdiv($minutes, 60) }} h {{ sprintf('%02d', $minutes % 60) }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $attendance->note ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $attendances->links() }}
            @endif
        </section>

        @if ($abilities['attendance_manage'])
            <section class="page-section" aria-labelledby="hr-attendance-record-title">
                <h2 id="hr-attendance-record-title">{{ __('hr::ui.attendances.record_title') }}</h2>
                <p class="page-description">{{ __('hr::ui.attendances.record_description') }}</p>
                <form class="settings-form hr-form" method="post" action="{{ route('hr.attendances.store') }}">
                    @csrf
                    <div class="hr-form-grid">
                        <div class="form-field">
                            <label for="attendance-employee">{{ __('hr::ui.attendances.employee') }}</label>
                            <select id="attendance-employee" name="employee_id" required aria-invalid="{{ $errors->has('employee_id') ? 'true' : 'false' }}">
                                <option value="">{{ __('hr::ui.attendances.choose_employee') }}</option>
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
                            <label for="attendance-note">{{ __('hr::ui.attendances.note') }}</label>
                            <input id="attendance-note" name="note" type="text" maxlength="255" value="{{ old('note') }}">
                            @error('note')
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
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit">{{ __('hr::ui.attendances.submit') }}</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
