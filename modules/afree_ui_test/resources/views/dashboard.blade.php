@extends('layouts.app')

@section('title', 'Module de test | Afree-ERP')
@section('breadcrumb', 'Module de test')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/ui-test.css') }}">
@endsection

@section('content')
    <section class="welcome-hero" aria-labelledby="test-module-title">
        <div class="hero-copy">
            <span class="hero-kicker"><span class="status-dot" aria-hidden="true"></span>Outil d’équipe</span>
            <h1 id="test-module-title">Les idées prennent forme, ensemble.</h1>
            <p class="page-description">Notez une information utile et partagez-la avec les membres de votre organisation.</p>
            <div class="hero-meta" aria-label="Vérifications">
                <span class="hero-tag">Notes partagées</span>
                <span class="hero-tag">Espace privé à l’organisation</span>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <span class="hero-orbit"></span>
            <span class="hero-center">
                <svg width="35" height="35" viewBox="0 0 24 24" fill="none">
                    <path d="M6 4.75h12A1.75 1.75 0 0 1 19.75 6.5v11A1.75 1.75 0 0 1 18 19.25H6A1.75 1.75 0 0 1 4.25 17.5v-11A1.75 1.75 0 0 1 6 4.75Z" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M8 9h8M8 12h5m-5 3h7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="m15.5 4.75.75-2 1 2 2 .75-2 .75-1 2-.75-2-2-.75 2-.75Z" fill="#ffb22f"/>
                </svg>
            </span>
        </div>
    </section>

    <section class="ui-test-notes" aria-labelledby="team-notes-title">
        <header class="ui-test-notes-heading">
            <div>
                <span class="eyebrow">Votre espace partagé</span>
                <h2 id="team-notes-title">Notes de l’équipe</h2>
            </div>
            <span class="ui-test-note-count">{{ $notes->count() }} {{ $notes->count() === 1 ? 'note' : 'notes' }}</span>
        </header>

        @if (session('status'))
            <p class="ui-test-flash" role="status">{{ session('status') }}</p>
        @endif

        <div class="ui-test-notes-grid">
            <form class="ui-test-note-form" method="post" action="{{ url('/ui-test/notes') }}">
                @csrf
                <label for="note-content">Ajouter une note</label>
                <p>Un rappel, une idée ou une information à garder sous la main.</p>
                <textarea
                    id="note-content"
                    name="content"
                    rows="5"
                    maxlength="500"
                    placeholder="Écrivez votre note ici…"
                    aria-describedby="note-content-help{{ $errors->has('content') ? ' note-content-error' : '' }}"
                    required
                >{{ old('content') }}</textarea>
                <div class="ui-test-note-form-footer">
                    <small id="note-content-help">500 caractères maximum</small>
                    <button class="landing-button landing-button-primary" type="submit">Ajouter la note</button>
                </div>
                @error('content')
                    <p class="ui-test-field-error" id="note-content-error" role="alert">{{ $message }}</p>
                @enderror
            </form>

            <div class="ui-test-note-list" aria-label="Notes partagées">
                @forelse ($notes as $note)
                    <article class="ui-test-note">
                        <p>{{ $note->content }}</p>
                        <footer>
                            <span>{{ $note->user_id === (string) auth()->id() ? 'Par vous' : 'Par votre équipe' }} · {{ \Illuminate\Support\Carbon::parse($note->created_at)->format('d/m/Y à H:i') }}</span>
                            @if ($note->user_id === (string) auth()->id())
                                <form method="post" action="{{ url('/ui-test/notes/'.$note->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="ui-test-note-delete" type="submit" aria-label="Supprimer cette note">Supprimer</button>
                                </form>
                            @endif
                        </footer>
                    </article>
                @empty
                    <div class="ui-test-notes-empty">
                        <span class="ui-test-empty-mark" aria-hidden="true">✳</span>
                        <strong>Aucune note pour le moment</strong>
                        <p>Ajoutez la première note pour la partager avec votre équipe.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <p class="page-footer"><a class="module-link" href="/">← Retour au tableau de bord</a></p>
@endsection
