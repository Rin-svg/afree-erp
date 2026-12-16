@extends('layouts.app')

@section('title', __('hr::ui.edit.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-employee-edit-title">
            <header class="page-heading">
                <h1 id="hr-employee-edit-title">{{ __('hr::ui.edit.heading') }}</h1>
                <p class="page-description">{{ $employee->fullName() }} · {{ $employee->matricule }}</p>
            </header>

            @include('hr::_nav')

            @include('hr::employees._form', [
                'action' => route('hr.employees.update', ['employee' => $employee->id]),
                'method' => 'PATCH',
                'submitLabel' => __('hr::ui.edit.submit'),
                'cancelUrl' => route('hr.employees.show', ['employee' => $employee->id]),
                'employee' => $employee,
            ])
        </section>
    </div>
@endsection
