@extends('layouts.app')

@section('title', __('hr::ui.leave_types.create_title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_types.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-leave-type-create-title">
            <header class="page-heading">
                <h1 id="hr-leave-type-create-title">{{ __('hr::ui.leave_types.create_title') }}</h1>
            </header>

            @include('hr::_nav')

            @include('hr::leave-types._form', [
                'action' => route('hr.leave-types.store'),
                'method' => 'POST',
                'submitLabel' => __('hr::ui.leave_types.submit_create'),
                'leaveType' => null,
            ])
        </section>
    </div>
@endsection
