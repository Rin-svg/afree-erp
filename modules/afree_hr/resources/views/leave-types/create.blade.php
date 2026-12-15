@extends('layouts.app')

@section('title', __('hr::ui.leave_types.create_title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_types.create_title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-leave-type-create-title">
        <header class="page-heading">
            <h1 id="hr-leave-type-create-title">{{ __('hr::ui.leave_types.create_heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.leave_types.create_description') }}</p>
        </header>

        @include('hr::leave-types._form', [
            'action' => route('hr.leave-types.store'),
            'method' => 'POST',
            'submitLabel' => __('hr::ui.leave_types.create_submit'),
            'leaveType' => null,
        ])
    </section>
@endsection
