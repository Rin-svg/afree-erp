@extends('layouts.app')

@section('title', __('service::ui.form.create_title').' | Afree-ERP')
@section('breadcrumb', __('service::ui.form.create_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/service.css') }}">
@endsection

@section('content')
    <div class="service-page">
        <section class="page-section" aria-labelledby="service-create-title">
            <header class="page-heading">
                <p class="service-eyebrow">{{ __('service::ui.eyebrow') }}</p>
                <h1 id="service-create-title">{{ __('service::ui.form.create_title') }}</h1>
            </header>
            @include('service::interventions._form')
        </section>
    </div>
@endsection
