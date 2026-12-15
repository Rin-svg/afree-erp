@extends('layouts.app')

@section('title', __('ui.dashboard.title').' | Afree-ERP')
@section('breadcrumb', __('ui.dashboard.title'))

@section('content')
    <section class="landing-hero" aria-labelledby="dashboard-title">
        <div class="landing-copy">
            <p class="landing-kicker"><span class="status-dot" aria-hidden="true"></span>{{ __('ui.dashboard.active') }}</p>
            <h1 class="landing-title" id="dashboard-title">{{ __('ui.dashboard.hero') }} <span class="landing-highlight">{{ __('ui.dashboard.highlight') }}</span></h1>
            <p class="landing-tagline">{{ __('ui.dashboard.tagline') }}</p>
            <p class="landing-description">{{ __('ui.dashboard.description') }}</p>
            <div class="landing-actions">
                <a class="landing-button landing-button-primary" href="#modules">{{ __('ui.dashboard.explore') }}</a>
                <a class="landing-button landing-button-secondary" href="#socle">{{ __('ui.dashboard.discover') }}</a>
            </div>
        </div>
        <aside class="landing-note" aria-label="{{ trans_choice(count($navigation) === 1 ? 'ui.dashboard.available_one' : 'ui.dashboard.available_many', count($navigation), ['count' => count($navigation)]) }}">
            <svg viewBox="0 0 70 65" fill="none" aria-hidden="true">
                <path d="M4 3c19 4 32 19 39 39" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <path d="m34 38 11 8 3-13" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>{{ trans_choice(count($navigation) === 1 ? 'ui.dashboard.available_one' : 'ui.dashboard.available_many', count($navigation), ['count' => count($navigation)]) }}</span>
        </aside>
    </section>

    <section class="launcher-section" id="modules" aria-labelledby="modules-title">
        <header class="launcher-heading">
            <h2 id="modules-title">{{ __('ui.dashboard.applications') }}</h2>
            <p>{{ __('ui.dashboard.applications_description') }}</p>
        </header>
        <div class="module-grid">
            @forelse ($navigation as $item)
                <a class="module-card" href="{{ $item->path }}">
                    <span class="module-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none">
                            <path d="M7 10.5A3.5 3.5 0 0 1 10.5 7h10A3.5 3.5 0 0 1 24 10.5v10a3.5 3.5 0 0 1-3.5 3.5h-10A3.5 3.5 0 0 1 7 20.5v-10ZM27 10.5A3.5 3.5 0 0 1 30.5 7h7a3.5 3.5 0 0 1 3.5 3.5v7a3.5 3.5 0 0 1-3.5 3.5h-7a3.5 3.5 0 0 1-3.5-3.5v-7ZM27 30.5a3.5 3.5 0 0 1 3.5-3.5h7a3.5 3.5 0 0 1 3.5 3.5v7a3.5 3.5 0 0 1-3.5 3.5h-7a3.5 3.5 0 0 1-3.5-3.5v-7ZM7 30.5A3.5 3.5 0 0 1 10.5 27h10a3.5 3.5 0 0 1 3.5 3.5v7a3.5 3.5 0 0 1-3.5 3.5h-10A3.5 3.5 0 0 1 7 37.5v-7Z" fill="currentColor"/>
                            <circle cx="17.5" cy="15.5" r="2" fill="#ffb22f"/>
                            <path d="M34 10v5m-2.5-2.5h5" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span class="module-copy">
                        <span class="module-name">{{ __('modules')[$item->id] ?? $item->label }}</span>
                        <small class="module-subtitle">{{ $item->module }}</small>
                    </span>
                    <span class="module-arrow" aria-hidden="true">→</span>
                </a>
            @empty
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h5A1.5 1.5 0 0 1 12 5.5v5a1.5 1.5 0 0 1-1.5 1.5h-5A1.5 1.5 0 0 1 4 10.5v-5ZM14 5.5A1.5 1.5 0 0 1 15.5 4h3A1.5 1.5 0 0 1 20 5.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 14 8.5v-3Z" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M4 15h7m-3.5-3.5v7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </span>
                    {{ __('ui.dashboard.empty') }}
                </div>
            @endforelse
        </div>
    </section>

    <section class="status-section" id="socle" aria-labelledby="status-title">
        <div class="section-heading">
            <span id="status-title">{{ __('ui.dashboard.platform') }}</span>
            <small>{{ __('ui.dashboard.platform_description') }}</small>
        </div>
        <div class="card-grid" aria-label="{{ __('ui.dashboard.application_state') }}">
            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">{{ __('ui.dashboard.architecture') }}</span>
                    <span class="stat-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                            <rect x="3.5" y="4" width="7" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="13.5" y="4" width="7" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="8.5" y="13.5" width="7" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M7 10.5v1.2h10v-1.2M12 11.7v1.8" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                    </span>
                </div>
                <strong class="stat-value">{{ __('ui.dashboard.modular_monolith') }}</strong>
                <small class="stat-note">{{ __('ui.dashboard.architecture_description') }}</small>
            </article>
            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">{{ __('ui.dashboard.visible_modules') }}</span>
                    <span class="stat-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                            <rect x="4" y="4" width="6.5" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                    </span>
                </div>
                <strong class="stat-value">{{ count($navigation) }}</strong>
                <small class="stat-note">{{ __('ui.dashboard.modules_description') }}</small>
            </article>
            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">{{ __('ui.dashboard.application') }}</span>
                    <span class="stat-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                            <path d="M4 13h4l2.2-6 3.6 10 2.2-5H20" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>
                <strong class="stat-value">{{ __('ui.dashboard.operational') }}</strong>
                <small class="stat-note">{{ __('ui.dashboard.application_description') }}</small>
            </article>
        </div>
        <p class="page-footer">{{ __('ui.dashboard.demo_footer') }} · {{ now()->format('d/m/Y H:i') }}</p>
    </section>
@endsection
