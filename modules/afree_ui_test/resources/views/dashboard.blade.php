@extends('layouts.app')

@section('title', 'Module de test | Afree-ERP')

@section('content')
    <div class="eyebrow">Vérification du socle</div>
    <div class="page-heading">
        <div>
            <h1>Module de test</h1>
            <p class="page-description">Cette page est fournie par un module indépendant et n’est accessible que lorsque celui-ci est actif.</p>
        </div>
        <span class="status-pill"><span class="status-dot" aria-hidden="true"></span>Module activé</span>
    </div>

    <section class="card-grid" aria-label="Résultats de vérification">
        <article class="stat-card">
            <span class="stat-label">Interface du socle</span>
            <strong class="stat-value">Opérationnelle</strong>
            <small class="stat-note">Layout partagé chargé par le module</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Routage modulaire</span>
            <strong class="stat-value">Opérationnel</strong>
            <small class="stat-note">Route web déclarée dans le manifeste</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Contrôle d’état</span>
            <strong class="stat-value">Actif</strong>
            <small class="stat-note">Le middleware du socle protège cette page</small>
        </article>
    </section>

    <div class="section-heading"><span>Résultat</span></div>
    <section class="panel">
        <div class="empty-state">Le socle, le layout partagé, la navigation et le chargement des vues du module fonctionnent ensemble.</div>
    </section>
    <p class="page-footer"><a class="module-link" href="/">Retour au tableau de bord</a></p>
@endsection
