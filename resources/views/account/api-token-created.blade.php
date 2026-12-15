@extends('layouts.app')

@section('title', __('ui.tokens.created_title').' | Afree-ERP')
@section('breadcrumb', __('ui.tokens.created_title'))

@section('content')
    <section class="page-section" aria-labelledby="token-created-title">
        <h1 id="token-created-title">{{ __('ui.tokens.created_title') }}</h1>
        <p class="page-description">{{ __('ui.tokens.created_description') }}</p>
        <div class="form-field">
            <label for="plain-text-token">{{ __('ui.tokens.secret') }}</label>
            <textarea id="plain-text-token" rows="4" readonly autocomplete="off">{{ $plainTextToken }}</textarea>
        </div>
        <p><a class="module-link" href="{{ route('account.api-tokens') }}">{{ __('ui.tokens.back') }}</a></p>
    </section>
@endsection
