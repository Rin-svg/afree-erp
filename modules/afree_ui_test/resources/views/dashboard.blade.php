@extends('layouts.app')

@section('title', 'Module de test | Afree-ERP')
@section('breadcrumb', 'Module de test')

@section('content')
    <section class="welcome-hero" aria-labelledby="test-module-title">
        <div class="hero-copy">
            <span class="hero-kicker"><span class="status-dot" aria-hidden="true"></span>Module activé</span>
            <h1 id="test-module-title">Module de test</h1>
            <p class="page-description">Cette page est fournie par un module indépendant et n’est accessible que lorsque celui-ci est actif.</p>
            <div class="hero-meta" aria-label="Vérifications">
                <span class="hero-tag">Page module</span>
                <span class="hero-tag">Layout partagé</span>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <span class="hero-orbit"></span>
            <span class="hero-center">
                <svg width="35" height="35" viewBox="0 0 24 24" fill="none">
                    <path d="M5 5.5A1.5 1.5 0 0 1 6.5 4h11A1.5 1.5 0 0 1 19 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 18.5v-13Z" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M8 8h8M8 12h3m-3 4h5m2-4 1.2 1.2L19 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
        </div>
    </section>

    <section class="card-grid" aria-label="Résultats de vérification">
        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Interface du socle</span>
                <span class="stat-icon" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                        <rect x="3.5" y="4.5" width="17" height="15" rx="2" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M3.5 9h17M7 6.8h.1m2.8 0h.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
            </div>
            <strong class="stat-value">Opérationnelle</strong>
            <small class="stat-note">Layout partagé chargé par le module</small>
        </article>
        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Routage modulaire</span>
                <span class="stat-icon" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                        <circle cx="6" cy="6" r="2" stroke="currentColor" stroke-width="1.5"/>
                        <circle cx="18" cy="18" r="2" stroke="currentColor" stroke-width="1.5"/>
                        <circle cx="18" cy="6" r="2" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M8 6h5a5 5 0 0 1 5 5v5M6 8v7a3 3 0 0 0 3 3h7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
            </div>
            <strong class="stat-value">Opérationnel</strong>
            <small class="stat-note">Route web déclarée dans le manifeste</small>
        </article>
        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Contrôle d’état</span>
                <span class="stat-icon" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                        <path d="M12 3 19 6v5c0 4.5-2.9 8-7 10-4.1-2-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            </div>
            <strong class="stat-value">Actif</strong>
            <small class="stat-note">Le middleware du socle protège cette page</small>
        </article>
    </section>

    <section class="test-summary" aria-label="Résultat du test">
        <span class="test-summary-icon" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                <path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <span><strong>Résultat : tout fonctionne</strong>Le socle, le layout partagé, la navigation et le chargement des vues du module fonctionnent ensemble.</span>
    </section>
    <p class="page-footer"><a class="module-link" href="/">← Retour au tableau de bord</a></p>
@endsection
