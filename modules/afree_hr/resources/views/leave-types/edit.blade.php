@extends('layouts.app')

@section('title', __('hr::ui.leave_types.edit_title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_types.edit_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-leave-type-edit-title">
            <header class="page-heading">
                <h1 id="hr-leave-type-edit-title">{{ __('hr::ui.leave_types.edit_title') }}</h1>
                <p class="page-description">{{ $leaveType->name }} · {{ $leaveType->code }}</p>
            </header>

            @include('hr::_nav')

            @include('hr::leave-types._form', [
                'action' => route('hr.leave-types.update', ['leaveType' => $leaveType->id]),
                'method' => 'PATCH',
                'submitLabel' => __('hr::ui.leave_types.submit_edit'),
                'leaveType' => $leaveType,
            ])
        </section>
    </div>
@endsection
