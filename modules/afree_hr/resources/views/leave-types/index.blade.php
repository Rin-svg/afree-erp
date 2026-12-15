@extends('layouts.app')

@section('title', __('hr::ui.leave_types.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_types.title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-leave-types-title">
        <header class="page-heading">
            <h1 id="hr-leave-types-title">{{ __('hr::ui.leave_types.heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.leave_types.description') }}</p>
            <div class="form-actions">
                @if ($abilities['leave_type_manage'])
                    <a class="button button-primary" href="{{ route('hr.leave-types.create') }}">{{ __('hr::ui.leave_types.new') }}</a>
                @endif
                <a class="button" href="{{ route('hr.leaves.index') }}">{{ __('hr::ui.leaves.title') }}</a>
                <a class="button" href="{{ route('hr.index') }}">{{ __('hr::ui.common.back_employees') }}</a>
            </div>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->has('hr'))
            <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
        @endif

        @if ($leaveTypes->isEmpty())
            <p>{{ __('hr::ui.leave_types.empty') }}</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('hr::ui.leave_types.code') }}</th>
                            <th scope="col">{{ __('hr::ui.leave_types.name') }}</th>
                            <th scope="col">{{ __('hr::ui.leave_types.paid') }}</th>
                            <th scope="col">{{ __('hr::ui.leave_types.allowance') }}</th>
                            <th scope="col">{{ __('hr::ui.leave_types.active') }}</th>
                            @if ($abilities['leave_type_manage'])
                                <th scope="col">{{ __('hr::ui.common.actions') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaveTypes as $leaveType)
                            <tr>
                                <td>{{ $leaveType->code }}</td>
                                <td>{{ $leaveType->name }}</td>
                                <td>{{ $leaveType->is_paid ? __('hr::ui.common.yes') : __('hr::ui.common.no') }}</td>
                                <td>{{ $leaveType->annual_allowance ?? __('hr::ui.show.no_limit') }}</td>
                                <td>{{ $leaveType->is_active ? __('hr::ui.common.yes') : __('hr::ui.common.no') }}</td>
                                @if ($abilities['leave_type_manage'])
                                    <td>
                                        <a class="button" href="{{ route('hr.leave-types.edit', ['leaveType' => $leaveType->id]) }}">{{ __('hr::ui.leave_types.edit') }}</a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
