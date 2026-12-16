@extends('layouts.app')

@section('title', $employee->fullName().' | Afree-ERP')
@section('breadcrumb', __('hr::ui.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-employee-title">
            <header class="page-heading">
                <h1 id="hr-employee-title">{{ $employee->fullName() }}</h1>
                <p class="page-description">{{ $employee->matricule }} · {{ __('hr::ui.status.'.$employee->status) }}</p>
                <div class="hr-actions">
                    @if ($abilities['employee_update'] && $employee->isActive())
                        <a class="button button-primary" href="{{ route('hr.employees.edit', ['employee' => $employee->id]) }}">{{ __('hr::ui.show.edit') }}</a>
                    @endif
                    @if ($abilities['leave_request'] && $employee->isActive())
                        <a class="button" href="{{ route('hr.leave-requests.create', ['employee_id' => $employee->id]) }}">{{ __('hr::ui.show.new_leave') }}</a>
                    @endif
                    <a class="button" href="{{ route('hr.index') }}">{{ __('hr::ui.show.back') }}</a>
                </div>
            </header>

            @include('hr::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('hr'))
                <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
            @endif

            <dl>
                <dt>{{ __('hr::ui.fields.job_title') }}</dt>
                <dd>{{ $employee->job_title ?? '—' }}</dd>
                <dt>{{ __('hr::ui.fields.department') }}</dt>
                <dd>{{ $employee->department ?? '—' }}</dd>
                <dt>{{ __('hr::ui.fields.hire_date') }}</dt>
                <dd>{{ substr($employee->hire_date, 0, 10) }}</dd>
                <dt>{{ __('hr::ui.fields.contract_type') }}</dt>
                <dd>{{ __('hr::ui.contract_type.'.$employee->contract_type) }}</dd>
                <dt>{{ __('hr::ui.fields.email') }}</dt>
                <dd>{{ $employee->email ?? '—' }}</dd>
                <dt>{{ __('hr::ui.fields.phone') }}</dt>
                <dd>{{ $employee->phone ?? '—' }}</dd>
                @if ($employee->termination_date !== null)
                    <dt>{{ __('hr::ui.fields.termination_date') }}</dt>
                    <dd>{{ substr($employee->termination_date, 0, 10) }}</dd>
                @endif
            </dl>
        </section>

        @if ($balances !== null)
            <section class="page-section" aria-labelledby="hr-balances-title">
                <h2 id="hr-balances-title">{{ __('hr::ui.show.balances') }}</h2>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('hr::ui.show.leave_type') }}</th>
                            <th scope="col">{{ __('hr::ui.show.allowance') }}</th>
                            <th scope="col">{{ __('hr::ui.show.approved') }}</th>
                            <th scope="col">{{ __('hr::ui.show.pending') }}</th>
                            <th scope="col">{{ __('hr::ui.show.remaining') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($balances as $balance)
                            <tr>
                                <td>{{ $balance['name'] }}</td>
                                <td>{{ $balance['allowance'] ?? __('hr::ui.show.no_limit') }}</td>
                                <td>{{ $balance['approved'] }}</td>
                                <td>{{ $balance['pending'] }}</td>
                                <td>{{ $balance['remaining'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <section class="page-section" aria-labelledby="hr-leaves-title">
                <h2 id="hr-leaves-title">{{ __('hr::ui.show.leaves') }}</h2>
                @forelse ($leaves as $leave)
                    <p>{{ $leave->leaveType->name }} : {{ substr($leave->start_date, 0, 10) }} → {{ substr($leave->end_date, 0, 10) }} ({{ $leave->days }} {{ __('hr::ui.show.days') }}) — {{ __('hr::ui.leave_status.'.$leave->status) }}</p>
                @empty
                    <p>{{ __('hr::ui.show.no_leaves') }}</p>
                @endforelse
            </section>
        @endif

        @if ($summary !== null)
            <section class="page-section" aria-labelledby="hr-summary-title">
                <h2 id="hr-summary-title">{{ __('hr::ui.show.summary') }} ({{ $summary['month'] }})</h2>
                <ul>
                    <li>{{ __('hr::ui.show.working_days') }} : {{ $summary['working_days'] }}</li>
                    <li>{{ __('hr::ui.show.present_days') }} : {{ $summary['present_days'] }}</li>
                    <li>{{ __('hr::ui.show.absent_days') }} : {{ $summary['absent_days'] }}</li>
                    <li>{{ __('hr::ui.show.leave_days') }} : {{ $summary['approved_leave_days'] }}</li>
                    <li>{{ __('hr::ui.show.unrecorded_days') }} : {{ $summary['unrecorded_days'] }}</li>
                    <li>{{ __('hr::ui.show.worked_hours') }} : {{ $summary['worked_hours'] }}</li>
                </ul>
            </section>
        @endif

        @if ($abilities['employee_terminate'] && $employee->isActive())
            <section class="page-section" aria-labelledby="hr-terminate-title">
                <h2 id="hr-terminate-title">{{ __('hr::ui.terminate.title') }}</h2>
                <p class="page-description">{{ __('hr::ui.terminate.description') }}</p>
                <form class="settings-form hr-form" method="post" action="{{ route('hr.employees.terminate', ['employee' => $employee->id]) }}" onsubmit="return confirm('{{ __('hr::ui.terminate.confirm') }}')">
                    @csrf
                    <div class="hr-form-grid">
                        <div class="form-field">
                            <label for="termination-date">{{ __('hr::ui.terminate.date') }}</label>
                            <input id="termination-date" name="termination_date" type="date" required value="{{ old('termination_date') }}" aria-invalid="{{ $errors->has('termination_date') ? 'true' : 'false' }}">
                            @error('termination_date')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="termination-reason">{{ __('hr::ui.terminate.reason') }}</label>
                            <input id="termination-reason" name="reason" type="text" maxlength="255" value="{{ old('reason') }}">
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit">{{ __('hr::ui.terminate.submit') }}</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
