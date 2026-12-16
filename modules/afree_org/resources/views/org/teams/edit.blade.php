@extends('layouts.app')

@section('title', __('org::ui.teams.edit_title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.teams.edit_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-team-edit-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-team-edit-title">{{ __('org::ui.teams.edit_heading') }}</h1>
                <p class="page-description">{{ __('org::ui.teams.edit_description') }}</p>
            </header>

            @include('org::org.teams._form', ['team' => $team])
            <p><a class="org-link" href="{{ route('org.teams.show', ['team' => $team->id]) }}">{{ __('org::ui.teams.back') }}</a></p>
        </section>
    </div>
@endsection
