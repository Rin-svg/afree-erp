@extends('layouts.app')

@section('title', __('org::ui.departments.edit_title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.departments.edit_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav', ['abilities' => $abilities])

        <section class="page-section" aria-labelledby="org-department-edit-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-department-edit-title">{{ __('org::ui.departments.edit_heading') }}</h1>
                <p class="page-description">{{ __('org::ui.departments.edit_description') }}</p>
            </header>

            @include('org::org.departments._form', ['department' => $department])
            <p><a class="org-link" href="{{ route('org.departments.index') }}">{{ __('org::ui.departments.back') }}</a></p>
        </section>
    </div>
@endsection
