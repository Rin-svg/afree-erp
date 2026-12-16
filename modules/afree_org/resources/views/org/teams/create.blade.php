@extends('layouts.app')

@section('title', __('org::ui.teams.create_title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.teams.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-team-create-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-team-create-title">{{ __('org::ui.teams.create_heading') }}</h1>
                <p class="page-description">{{ __('org::ui.teams.create_description') }}</p>
            </header>

            @include('org::org.teams._form', ['team' => null])
            <p><a class="org-link" href="{{ route('org.teams.index') }}">{{ __('org::ui.teams.back') }}</a></p>
        </section>
    </div>
@endsection
