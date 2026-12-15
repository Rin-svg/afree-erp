@extends('layouts.app')

@section('title', __('crm::ui.leads.edit.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.leads.edit.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="lead-edit-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ $lead->name }}</p>
                <h1 id="lead-edit-title">{{ __('crm::ui.leads.edit.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.leads.edit.description') }}</p>
            </header>

            @include('crm::crm.leads._form', [
                'action' => route('crm.leads.update', ['lead' => $lead->id]),
                'method' => 'PATCH',
                'submitLabel' => __('crm::ui.leads.edit.submit'),
                'cancelUrl' => route('crm.leads.show', ['lead' => $lead->id]),
                'cancelLabel' => __('crm::ui.leads.edit.cancel'),
                'lead' => $lead,
            ])
        </section>
    </div>
@endsection
