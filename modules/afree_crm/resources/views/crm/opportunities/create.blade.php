@extends('layouts.app')

@section('title', __('crm::ui.opportunities.create.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.opportunities.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="opportunity-create-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.eyebrow') }}</p>
                <h1 id="opportunity-create-title">{{ __('crm::ui.opportunities.create.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.opportunities.create.description') }}</p>
            </header>

            @include('crm::crm.opportunities._form', [
                'action' => route('crm.opportunities.store'),
                'method' => 'POST',
                'submitLabel' => __('crm::ui.opportunities.create.submit'),
                'cancelUrl' => route('crm.index'),
                'cancelLabel' => __('crm::ui.opportunities.create.cancel'),
                'opportunity' => $opportunity,
                'lead' => $lead,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
