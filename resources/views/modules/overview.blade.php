@extends('layouts.app')

@section('title', $title.' | Afree-ERP')
@section('breadcrumb', $title)

@section('content')
    <section class="page-section" aria-labelledby="module-title">
        <header class="page-heading">
            <p class="eyebrow">{{ __('ui.module_overview.active') }}</p>
            <h1 id="module-title">{{ $title }}</h1>
            <p class="page-description">{{ $description }}</p>
        </header>
        <div class="panel empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </span>
            <p>{{ __('ui.module_overview.notice') }}</p>
        </div>
    </section>
@endsection
