@extends('layouts.app')

@section('title', __('partners::ui.edit.title').' | Afree-ERP')
@section('breadcrumb', __('partners::ui.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/partners.css') }}">
@endsection

@section('content')
    <div class="partners-page">
        <section class="page-section" aria-labelledby="partner-edit-title">
            <header class="page-heading">
                <p class="partners-eyebrow">{{ $partner->name }}</p>
                <h1 id="partner-edit-title">{{ __('partners::ui.edit.heading') }}</h1>
                <p class="page-description">{{ __('partners::ui.edit.description') }}</p>
            </header>

            @include('partners::partners._form', [
                'action' => route('partners.update', ['partner' => $partner->id]),
                'method' => 'PATCH',
                'submitLabel' => __('partners::ui.edit.submit'),
                'cancelUrl' => route('partners.show', ['partner' => $partner->id]),
                'cancelLabel' => __('partners::ui.edit.cancel'),
                'partner' => $partner,
            ])
        </section>
    </div>
@endsection
