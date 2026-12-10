@extends('layouts.app')

@section('title', 'Vue d’ensemble | Afree-ERP')

@section('content')
    <div class="eyebrow">Votre espace de gestion</div>
    <div class="page-heading">
        <div>
            <h1>Vue d’ensemble</h1>
            <p class="page-description">Le socle Afree-ERP est prêt. Retrouvez ici l’état de l’application et les modules métier activés.</p>
        </div>
        <span class="status-pill"><span class="status-dot" aria-hidden="true"></span>Socle actif</span>
    </div>

    <section class="card-grid" aria-label="État de l’application">
        <article class="stat-card">
            <span class="stat-label">Architecture</span>
            <strong class="stat-value">Monolithe modulaire</strong>
            <small class="stat-note">Modules isolés, socle partagé</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Modules visibles</span>
            <strong class="stat-value">{{ count($navigation) }}</strong>
            <small class="stat-note">Selon les modules actifs et vos permissions</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Application</span>
            <strong class="stat-value">Opérationnelle</strong>
            <small class="stat-note">Interface web du socle Afree-ERP</small>
        </article>
    </section>

    <div class="section-heading">
        <span>Modules disponibles</span>
        <small>Navigation filtrée par l’état du module et les permissions</small>
    </div>
    <section class="panel" aria-label="Modules disponibles">
        @forelse ($navigation as $item)
            <div class="module-row">
                <div class="module-name">
                    <span class="module-icon" aria-hidden="true">◈</span>
                    <span>{{ $item->label }}<small class="module-subtitle">{{ $item->module }}</small></span>
                </div>
                <a class="module-link" href="{{ $item->path }}">Ouvrir</a>
            </div>
        @empty
            <div class="empty-state">
                Aucun module actif n’expose encore d’écran. Activez le module de test pour vérifier la navigation et l’interface modulaire.
            </div>
        @endforelse
    </section>

    <p class="page-footer">Afree-ERP · Interface de démonstration du socle · {{ now()->format('d/m/Y H:i') }}</p>
@endsection
