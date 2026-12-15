@extends('layouts.app')

@section('title', __('hr::ui.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-title">
        <header class="page-heading">
            <h1 id="hr-title">{{ __('hr::ui.index.heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.index.description') }}</p>
            <div class="form-actions">
                @if ($abilities['leave_request'])
                    <a class="button button-primary" href="{{ route('hr.leaves.create') }}">{{ __('hr::ui.leaves.new') }}</a>
                @endif
                @if ($abilities['leave_read'])
                    <a class="button" href="{{ route('hr.leaves.index') }}">{{ __('hr::ui.leaves.title') }}</a>
                    <a class="button" href="{{ route('hr.leave-types.index') }}">{{ __('hr::ui.leave_types.title') }}</a>
                @endif
                @if ($abilities['attendance_read'])
                    <a class="button" href="{{ route('hr.attendances.index') }}">{{ __('hr::ui.attendances.title') }}</a>
                @endif
            </div>
        </header>

        @if (session('status'))
            <p class="notice notice-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->has('hr'))
            <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
        @endif

        <form method="get" action="{{ route('hr.index') }}">
            <label for="hr-q">{{ __('hr::ui.index.search') }}</label>
            <input id="hr-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="120">
            <label for="hr-status">{{ __('hr::ui.index.status') }}</label>
            <select id="hr-status" name="status">
                <option value="">{{ __('hr::ui.index.all') }}</option>
                @foreach (['active', 'terminated'] as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('hr::ui.status.'.$status) }}</option>
                @endforeach
            </select>
            <button type="submit" class="button">{{ __('hr::ui.index.filter') }}</button>
        </form>

        @if ($employees->isEmpty())
            <p>{{ __('hr::ui.index.empty') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('hr::ui.fields.matricule') }}</th>
                        <th scope="col">{{ __('hr::ui.fields.name') }}</th>
                        <th scope="col">{{ __('hr::ui.fields.job_title') }}</th>
                        <th scope="col">{{ __('hr::ui.fields.department') }}</th>
                        <th scope="col">{{ __('hr::ui.fields.status') }}</th>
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
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $employees->links() }}
        @endif
    </section>
@endsection
