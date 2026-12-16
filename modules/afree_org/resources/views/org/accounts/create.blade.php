@extends('layouts.app')

@section('title', __('org::ui.accounts.create_title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.accounts.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-account-create-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-account-create-title">{{ __('org::ui.accounts.create_heading') }}</h1>
                <p class="page-description">{{ __('org::ui.accounts.create_description') }}</p>
            </header>

            @include('org::org.accounts._form', ['account' => null])
            <p><a class="org-link" href="{{ route('org.accounts.index') }}">{{ __('org::ui.accounts.back') }}</a></p>
        </section>
    </div>
@endsection
