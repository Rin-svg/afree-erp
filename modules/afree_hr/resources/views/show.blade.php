@extends('layouts.app')

@section('title', $employee->fullName().' | Afree-ERP')
@section('breadcrumb', __('hr::ui.title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-employee-title">
        <header class="page-heading">
            <h1 id="hr-employee-title">{{ $employee->fullName() }}</h1>
            <p class="page-description">{{ $employee->matricule }} · {{ __('hr::ui.status.'.$employee->status) }}</p>
        </header>

        <dl>
            <dt>{{ __('hr::ui.fields.job_title') }}</dt>
            <dd>{{ $employee->job_title ?? '—' }}</dd>
            <dt>{{ __('hr::ui.fields.department') }}</dt>
            <dd>{{ $employee->department ?? '—' }}</dd>
            <dt>{{ __('hr::ui.fields.hire_date') }}</dt>
            <dd>{{ substr($employee->hire_date, 0, 10) }}</dd>
            <dt>{{ __('hr::ui.fields.contract_type') }}</dt>
            <dd>{{ $employee->contract_type }}</dd>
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

    <p><a href="{{ route('hr.index') }}">{{ __('hr::ui.show.back') }}</a></p>
@endsection
