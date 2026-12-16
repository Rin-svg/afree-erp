@extends('layouts.app')

@section('title', __('org::ui.departments.create_title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.departments.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav', ['abilities' => $abilities])

        <section class="page-section" aria-labelledby="org-department-create-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-department-create-title">{{ __('org::ui.departments.create_heading') }}</h1>
                <p class="page-description">{{ __('org::ui.departments.create_description') }}</p>
            </header>

            @include('org::org.departments._form', ['department' => null])
            <p><a class="org-link" href="{{ route('org.departments.index') }}">{{ __('org::ui.departments.back') }}</a></p>
        </section>
    </div>
@endsection
