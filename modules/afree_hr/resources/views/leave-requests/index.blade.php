@extends('layouts.app')

@section('title', __('hr::ui.leave_requests.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_requests.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-leave-requests-title">
            <header class="page-heading">
                <h1 id="hr-leave-requests-title">{{ __('hr::ui.leave_requests.title') }}</h1>
                <p class="page-description">{{ __('hr::ui.leave_requests.description') }}</p>
                @if ($abilities['leave_request'])
                    <div class="hr-actions">
                        <a class="button button-primary" href="{{ route('hr.leave-requests.create') }}">{{ __('hr::ui.leave_requests.new') }}</a>
                    </div>
                @endif
            </header>

            @include('hr::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('hr'))
                <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
            @endif

            <form class="hr-filters" method="get" action="{{ route('hr.leave-requests.index') }}">
                <div class="form-field">
                    <label for="leave-request-employee">{{ __('hr::ui.leave_requests.employee') }}</label>
                    <select id="leave-request-employee" name="employee_id">
                        <option value="">{{ __('hr::ui.leave_requests.all_employees') }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected($filters['employee_id'] === $employee->id)>{{ $employee->fullName() }} ({{ $employee->matricule }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field">
                    <label for="leave-request-status">{{ __('hr::ui.leave_requests.status') }}</label>
                    <select id="leave-request-status" name="status">
                        <option value="">{{ __('hr::ui.leave_requests.all_statuses') }}</option>
                        @foreach (\Afree\Hr\Domain\LeaveStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('hr::ui.leave_status.'.$status->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field">
                    <button class="button button-primary" type="submit">{{ __('hr::ui.leave_requests.filter') }}</button>
                </div>
                <div class="form-field">
                    <a class="button" href="{{ route('hr.leave-requests.index') }}">{{ __('hr::ui.leave_requests.reset') }}</a>
                </div>
            </form>

            @if ($requests->isEmpty())
                <p>{{ __('hr::ui.leave_requests.empty') }}</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hr::ui.leave_requests.employee') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_requests.type') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_requests.period') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_requests.days') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_requests.status') }}</th>
                                <th scope="col">{{ __('hr::ui.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $leaveRequest)
                                <tr>
                                    <td>{{ $employeeNames[$leaveRequest->employee_id] ?? $leaveRequest->employee_id }}</td>
                                    <td>{{ $leaveRequest->leaveType->name }}</td>
                                    <td>{{ substr($leaveRequest->start_date, 0, 10) }} → {{ substr($leaveRequest->end_date, 0, 10) }}</td>
                                    <td>{{ $leaveRequest->days }}</td>
                                    <td>
                                        <span class="hr-badge hr-badge-{{ $leaveRequest->status }}">{{ __('hr::ui.leave_status.'.$leaveRequest->status) }}</span>
                                    </td>
                                    <td>
                                        <div class="hr-row-actions">
                                            @if ($leaveRequest->status === 'pending')
                                                @if ($abilities['leave_approve'])
                                                    <form class="hr-inline-form" method="post" action="{{ route('hr.leave-requests.approve', ['leaveRequest' => $leaveRequest->id]) }}" onsubmit="return confirm('{{ __('hr::ui.leave_requests.approve_confirm') }}')">
                                                        @csrf
                                                        <button class="hr-inline-button" type="submit">{{ __('hr::ui.leave_requests.approve') }}</button>
                                                    </form>
                                                    <form class="hr-inline-form" method="post" action="{{ route('hr.leave-requests.reject', ['leaveRequest' => $leaveRequest->id]) }}" onsubmit="return confirm('{{ __('hr::ui.leave_requests.reject_confirm') }}')">
                                                        @csrf
                                                        <button class="hr-inline-button" type="submit">{{ __('hr::ui.leave_requests.reject') }}</button>
                                                    </form>
                                                @endif
                                                @if ($abilities['leave_request'])
                                                    <form class="hr-inline-form" method="post" action="{{ route('hr.leave-requests.cancel', ['leaveRequest' => $leaveRequest->id]) }}" onsubmit="return confirm('{{ __('hr::ui.leave_requests.cancel_confirm') }}')">
                                                        @csrf
                                                        <button class="hr-inline-button" type="submit">{{ __('hr::ui.leave_requests.cancel') }}</button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $requests->links() }}
            @endif
        </section>
    </div>
@endsection
