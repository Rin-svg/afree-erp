@extends('layouts.app')

@section('title', __('hr::ui.leave_types.edit_title').' | Afree-ERP')
@section('breadcrumb', __('hr::ui.leave_types.edit_title'))

@section('content')
    <section class="page-section" aria-labelledby="hr-leave-type-edit-title">
        <header class="page-heading">
            <h1 id="hr-leave-type-edit-title">{{ __('hr::ui.leave_types.edit_heading') }}</h1>
            <p class="page-description">{{ __('hr::ui.leave_types.edit_description') }}</p>
        </header>

        @include('hr::leave-types._form', [
            'action' => route('hr.leave-types.update', ['leaveType' => $leaveType->id]),
            'method' => 'PATCH',
            'submitLabel' => __('hr::ui.leave_types.edit_submit'),
            'leaveType' => $leaveType,
        ])
    </section>
@endsection
