@extends('layouts.app')

@section('title', __('hr::ui.leaves.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leaves.title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-leaves-title">
        <header class="page-heading">
            <h1 id="hr-leaves-title">{{ __('hr::ui.leaves.heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.leaves.description') }}</p>
            <div class="form-actions">
                @if ($abilities['leave_request'])
                    <a class="button button-primary" href="{{ route('hr.leaves.create') }}">{{ __('hr::ui.leaves.new') }}</a>
                @endif
                <a class="button" href="{{ route('hr.leave-types.index') }}">{{ __('hr::ui.leaves.types_link') }}</a>
                <a class="button" href="{{ route('hr.index') }}">{{ __('hr::ui.common.back_employees') }}</a>
            </div>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->has('hr'))
            <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
        @endif

        <form method="get" action="{{ route('hr.leaves.index') }}">
            <div class="form-field">
                <label for="leave-employee">{{ __('hr::ui.leaves.filter_employee') }}</label>
                <select id="leave-employee" name="employee_id">
                    <option value="">{{ __('hr::ui.leaves.all_employees') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected($filters['employee_id'] === $employee->id)>{{ $employee->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="leave-status">{{ __('hr::ui.leaves.filter_status') }}</label>
                <select id="leave-status" name="status">
                    <option value="">{{ __('hr::ui.leaves.all_statuses') }}</option>
                    @foreach (['pending', 'approved', 'rejected', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('hr::ui.leave_status.'.$status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="button button-primary">{{ __('hr::ui.common.apply') }}</button>
                <a class="button" href="{{ route('hr.leaves.index') }}">{{ __('hr::ui.common.reset') }}</a>
            </div>
        </form>

        @if ($leaves->isEmpty())
            <p>{{ __('hr::ui.leaves.empty') }}</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('hr::ui.leaves.employee') }}</th>
                            <th scope="col">{{ __('hr::ui.leaves.type') }}</th>
                            <th scope="col">{{ __('hr::ui.leaves.period') }}</th>
                            <th scope="col">{{ __('hr::ui.leaves.days') }}</th>
                            <th scope="col">{{ __('hr::ui.leaves.status') }}</th>
                            <th scope="col">{{ __('hr::ui.leaves.reason') }}</th>
                            <th scope="col">{{ __('hr::ui.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaves as $leave)
                            <tr>
                                <td>{{ $employeeNames[$leave->employee_id] ?? $leave->employee_id }}</td>
                                <td>{{ $leave->leaveType->name }}</td>
                                <td>{{ substr($leave->start_date, 0, 10) }} → {{ substr($leave->end_date, 0, 10) }}</td>
                                <td>{{ $leave->days }}</td>
                                <td>{{ __('hr::ui.leave_status.'.$leave->status) }}</td>
                                <td>{{ $leave->reason ?? '—' }}</td>
                                <td>
                                    @if ($leave->status === 'pending')
                                        <div class="form-actions">
                                            @if ($abilities['leave_approve'])
                                                <form method="post" action="{{ route('hr.leaves.approve', ['leaveRequest' => $leave->id]) }}" onsubmit="return confirm('{{ __('hr::ui.leaves.approve_confirm') }}')">
                                                    @csrf
                                                    <button type="submit" class="button button-primary">{{ __('hr::ui.leaves.approve') }}</button>
                                                </form>
                                                <form method="post" action="{{ route('hr.leaves.reject', ['leaveRequest' => $leave->id]) }}" onsubmit="return confirm('{{ __('hr::ui.leaves.reject_confirm') }}')">
                                                    @csrf
                                                    <button type="submit" class="button">{{ __('hr::ui.leaves.reject') }}</button>
                                                </form>
                                            @endif
                                            @if ($abilities['leave_request'])
                                                <form method="post" action="{{ route('hr.leaves.cancel', ['leaveRequest' => $leave->id]) }}" onsubmit="return confirm('{{ __('hr::ui.leaves.cancel_confirm') }}')">
                                                    @csrf
                                                    <button type="submit" class="button">{{ __('hr::ui.leaves.cancel') }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $leaves->links() }}
        @endif
    </section>
@endsection
