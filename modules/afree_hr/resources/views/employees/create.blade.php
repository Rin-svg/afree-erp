@extends('layouts.app')

@section('title', __('hr::ui.create.title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-employee-create-title">
            <header class="page-heading">
                <h1 id="hr-employee-create-title">{{ __('hr::ui.create.heading') }}</h1>
                <p class="page-description">{{ __('hr::ui.create.description') }}</p>
            </header>

            @include('hr::_nav')

            @include('hr::employees._form', [
                'action' => route('hr.employees.store'),
                'method' => 'POST',
                'submitLabel' => __('hr::ui.create.submit'),
                'cancelUrl' => route('hr.index'),
                'employee' => null,
            ])
        </section>
    </div>
@endsection
