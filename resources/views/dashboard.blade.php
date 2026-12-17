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
                            @switch($item->icon)
                                @case('box')
                                    <path d="m24 6 16 9v18l-16 9-16-9V15l16-9Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                                    <path d="m8 15 16 9 16-9M24 24v18M16 10.5l16 9" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                                    <circle cx="32" cy="19.5" r="2.5" fill="#ffb22f"/>
                                    @break
                                @case('users')
                                    <circle cx="18" cy="16" r="6" fill="currentColor"/>
                                    <circle cx="33" cy="18" r="4.5" fill="currentColor"/>
                                    <path d="M6 38c0-7 5.4-12 12-12s12 5 12 12v2H6v-2ZM29 28c6-1.6 12 2.4 13 8v4h-9" fill="currentColor"/>
                                    <circle cx="18" cy="16" r="2" fill="#ffb22f"/>
                                    @break
                                @case('funnel')
                                    <path d="M7 9h34L28 25v12l-8 4V25L7 9Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                                    <path d="M13 15h22" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                    <circle cx="34" cy="34" r="3" fill="#ffb22f"/>
                                    @break
                                @case('warehouse')
                                    <path d="M5 20 24 8l19 12v20H5V20Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                                    <path d="M12 40V24h24v16M18 29h4m4 0h4m-12 6h4m4 0h4" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M22 8h4v5h-4z" fill="#ffb22f"/>
                                    @break
                                @case('flask')
                                    <path d="M18 7h12M21 7v12L11 36a3 3 0 0 0 2.6 4.5h20.8A3 3 0 0 0 37 36L27 19V7" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M16 32h16l4 6H12l4-6Z" fill="currentColor"/>
                                    <circle cx="24" cy="28" r="2.5" fill="#ffb22f"/>
                                    @break
                                @case('clipboard-check')
                                    <rect x="10" y="10" width="28" height="32" rx="4" stroke="currentColor" stroke-width="3"/>
                                    <path d="M18 10V7h12v3M16 22h7m-7 7h5m5 1 3 3 7-8" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="17" cy="22" r="2" fill="#ffb22f"/>
                                    @break
                                @case('calendar-check')
                                    <rect x="7" y="10" width="34" height="30" rx="4" stroke="currentColor" stroke-width="3"/>
                                    <path d="M15 6v8m18-8v8M7 18h34M14 27h5m-5 7h5m7-5 4 4 8-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="16.5" cy="27" r="2" fill="#ffb22f"/>
                                    @break
                                @case('id-card')
                                    <rect x="5" y="9" width="38" height="30" rx="4" stroke="currentColor" stroke-width="3"/>
                                    <circle cx="17" cy="21" r="5" fill="currentColor"/>
                                    <path d="M9 34c1-5 4-8 8-8s7 3 8 8m4-16h7m-7 7h7m-7 7h5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="17" cy="19" r="1.5" fill="#ffb22f"/>
                                    @break
                                @case('cart')
                                    <circle cx="19" cy="39" r="3" fill="currentColor"/>
                                    <circle cx="34" cy="39" r="3" fill="currentColor"/>
                                    <path d="M5 8h6l4 20h20l4-13H13" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="38" cy="12" r="2.5" fill="#ffb22f"/>
                                    @break
                                @case('chart')
                                    <path d="M7 7v34h34" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M13 29h7v8h-7zm10-9h7v17h-7zm10-10h7v27h-7z" fill="currentColor"/>
                                    <circle cx="36.5" cy="12" r="2.5" fill="#ffb22f"/>
                                    @break
                                @default
                                    <path d="M10 10h12v12H10zM27 10h11v11H27zM27 27h11v11H27zM10 27h12v11H10z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                            @endswitch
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
