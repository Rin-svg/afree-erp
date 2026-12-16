@extends('layouts.app')

@section('title', __('crm::ui.opportunities.edit.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.opportunities.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="opportunity-edit-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ $opportunity->title }}</p>
                <h1 id="opportunity-edit-title">{{ __('crm::ui.opportunities.edit.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.opportunities.edit.description') }}</p>
            </header>

            @include('crm::crm.opportunities._form', [
                'action' => route('crm.opportunities.update', ['opportunity' => $opportunity->id]),
                'method' => 'PATCH',
                'submitLabel' => __('crm::ui.opportunities.edit.submit'),
                'cancelUrl' => route('crm.opportunities.show', ['opportunity' => $opportunity->id]),
                'cancelLabel' => __('crm::ui.opportunities.edit.cancel'),
                'opportunity' => $opportunity,
                'lead' => $lead,
                'defaultCurrency' => $defaultCurrency,
            ])
        </section>
    </div>
@endsection
