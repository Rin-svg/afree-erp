@extends('layouts.app')

@section('title', __('partners::ui.create.title').' | Afree-ERP')
@section('breadcrumb', __('partners::ui.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/partners.css') }}">
@endsection

@section('content')
    <div class="partners-page">
        <section class="page-section" aria-labelledby="partner-create-title">
            <header class="page-heading">
                <p class="partners-eyebrow">{{ __('partners::ui.eyebrow') }}</p>
                <h1 id="partner-create-title">{{ __('partners::ui.create.heading') }}</h1>
                <p class="page-description">{{ __('partners::ui.create.description') }}</p>
            </header>

            @include('partners::partners._form', [
                'action' => route('partners.store'),
                'method' => 'POST',
                'submitLabel' => __('partners::ui.create.submit'),
                'cancelUrl' => route('partners.index'),
                'cancelLabel' => __('partners::ui.create.cancel'),
                'partner' => $partner,
            ])
        </section>
    </div>
@endsection
