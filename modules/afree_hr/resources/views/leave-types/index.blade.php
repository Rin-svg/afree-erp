@extends('layouts.app')

@section('title', __('hr::ui.leave_types.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_types.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-leave-types-title">
            <header class="page-heading">
                <h1 id="hr-leave-types-title">{{ __('hr::ui.leave_types.title') }}</h1>
                <p class="page-description">{{ __('hr::ui.leave_types.description') }}</p>
                @if ($abilities['leave_type_manage'])
                    <div class="hr-actions">
                        <a class="button button-primary" href="{{ route('hr.leave-types.create') }}">{{ __('hr::ui.leave_types.new') }}</a>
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

            @if ($leaveTypes->isEmpty())
                <p>{{ __('hr::ui.leave_types.empty') }}</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hr::ui.leave_types.code') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_types.name') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_types.is_paid') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_types.annual_allowance') }}</th>
                                <th scope="col">{{ __('hr::ui.leave_types.is_active') }}</th>
                                <th scope="col">{{ __('hr::ui.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leaveTypes as $leaveType)
                                <tr>
                                    <td>{{ $leaveType->code }}</td>
                                    <td>{{ $leaveType->name }}</td>
                                    <td>{{ $leaveType->is_paid ? __('hr::ui.common.yes') : __('hr::ui.common.no') }}</td>
                                    <td>{{ $leaveType->annual_allowance === null ? __('hr::ui.leave_types.unlimited') : $leaveType->annual_allowance }}</td>
                                    <td>{{ $leaveType->is_active ? __('hr::ui.common.yes') : __('hr::ui.common.no') }}</td>
                                    <td>
                                        <div class="hr-row-actions">
                                            @if ($abilities['leave_type_manage'])
                                                <a href="{{ route('hr.leave-types.edit', ['leaveType' => $leaveType->id]) }}">{{ __('hr::ui.common.edit') }}</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
