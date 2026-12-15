@extends('layouts.app')

@section('title', __('crm::ui.leads.create.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.leads.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="lead-create-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.eyebrow') }}</p>
                <h1 id="lead-create-title">{{ __('crm::ui.leads.create.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.leads.create.description') }}</p>
            </header>

            @include('crm::crm.leads._form', [
                'action' => route('crm.leads.store'),
                'method' => 'POST',
                'submitLabel' => __('crm::ui.leads.create.submit'),
                'cancelUrl' => route('crm.leads.index'),
                'cancelLabel' => __('crm::ui.leads.create.cancel'),
                'lead' => $lead,
            ])
        </section>
    </div>
@endsection
