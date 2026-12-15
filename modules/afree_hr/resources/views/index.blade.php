@extends('layouts.app')

@section('title', __('hr::ui.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-title">
            <header class="page-heading">
                <h1 id="hr-title">{{ __('hr::ui.index.heading') }}</h1>
                <p class="page-description">{{ __('hr::ui.index.description') }}</p>
                @if ($abilities['employee_create'])
                    <div class="hr-actions">
                        <a class="button button-primary" href="{{ route('hr.employees.create') }}">{{ __('hr::ui.index.new') }}</a>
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

            <form class="hr-filters" method="get" action="{{ route('hr.index') }}">
                <div class="form-field">
                    <label for="hr-q">{{ __('hr::ui.index.search') }}</label>
                    <input id="hr-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="120">
                </div>
                <div class="form-field">
                    <label for="hr-status">{{ __('hr::ui.index.status') }}</label>
                    <select id="hr-status" name="status">
                        <option value="">{{ __('hr::ui.index.all') }}</option>
                        @foreach (['active', 'terminated'] as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('hr::ui.status.'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field">
                    <button type="submit" class="button button-primary">{{ __('hr::ui.index.filter') }}</button>
                </div>
            </form>

            @if ($employees->isEmpty())
                <p>{{ __('hr::ui.index.empty') }}</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hr::ui.fields.matricule') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.name') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.job_title') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.department') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.status') }}</th>
                                <th scope="col">{{ __('hr::ui.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($employees as $employee)
                                <tr>
                                    <td>{{ $employee->matricule }}</td>
                                    <td><a href="{{ route('hr.employees.show', ['employee' => $employee->id]) }}">{{ $employee->fullName() }}</a></td>
                                    <td>{{ $employee->job_title }}</td>
                                    <td>{{ $employee->department }}</td>
                                    <td>{{ __('hr::ui.status.'.$employee->status) }}</td>
                                    <td>
                                        <div class="hr-row-actions">
                                            <a href="{{ route('hr.employees.show', ['employee' => $employee->id]) }}">{{ __('hr::ui.common.view') }}</a>
                                            @if ($abilities['employee_update'] && $employee->isActive())
                                                <a href="{{ route('hr.employees.edit', ['employee' => $employee->id]) }}">{{ __('hr::ui.common.edit') }}</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $employees->links() }}
            @endif
        </section>
    </div>
@endsection
