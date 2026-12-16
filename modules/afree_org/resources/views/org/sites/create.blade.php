@extends('layouts.app')

@section('title', __('org::ui.sites.create_title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.sites.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-site-create-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-site-create-title">{{ __('org::ui.sites.create_heading') }}</h1>
                <p class="page-description">{{ __('org::ui.sites.create_description') }}</p>
            </header>

            @include('org::org.sites._form', ['site' => null])
            <p><a class="org-link" href="{{ route('org.sites.index') }}">{{ __('org::ui.sites.back') }}</a></p>
        </section>
    </div>
@endsection
