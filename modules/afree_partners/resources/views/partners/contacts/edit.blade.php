@extends('layouts.app')

@section('title', __('partners::ui.contacts.edit_title').' | Afree-ERP')
@section('breadcrumb', __('partners::ui.contacts.edit_title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/partners.css') }}">
@endsection

@section('content')
    <div class="partners-page">
        <section class="page-section" aria-labelledby="contact-edit-title">
            <header class="page-heading">
                <p class="partners-eyebrow">{{ $partner->name }}</p>
                <h1 id="contact-edit-title">{{ __('partners::ui.contacts.edit_heading') }}</h1>
                <p class="page-description">{{ __('partners::ui.contacts.edit_description') }}</p>
            </header>

            @if ($errors->has('partner'))
                <p class="notice notice-error" role="alert">{{ $errors->first('partner') }}</p>
            @endif

            <form class="settings-form partners-form" method="post" action="{{ route('partners.contacts.update', ['partner' => $partner->id, 'contact' => $contact->id]) }}">
                @csrf
                @method('PATCH')

                @include('partners::partners._contact-fields', ['contact' => $contact, 'idPrefix' => 'edit-contact'])

                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('partners::ui.contacts.edit_submit') }}</button>
                    <a class="button" href="{{ route('partners.show', ['partner' => $partner->id]) }}">{{ __('partners::ui.contacts.cancel') }}</a>
                </div>
            </form>
        </section>
    </div>
@endsection
