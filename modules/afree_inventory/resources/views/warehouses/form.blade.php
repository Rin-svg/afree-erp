@extends('layouts.app')

@php($editing = $warehouse !== null)

@section('title', ($editing ? 'Modifier l\'entrepôt' : 'Nouvel entrepôt').' | Afree-ERP')
@section('breadcrumb', $editing ? 'Modifier l\'entrepôt' : 'Nouvel entrepôt')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/inventory-reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-warehouses.css') }}">
@endsection

@section('content')
    <section class="inv-hero" aria-labelledby="inv-title">
        <div class="inv-hero-copy">
            <span class="inv-kicker"><span class="status-dot" aria-hidden="true"></span>Stocks et entrepôts</span>
            <h1 id="inv-title">{{ $editing ? 'Modifier l\'entrepôt '.$warehouse->code : 'Nouvel entrepôt' }}</h1>
            <p class="inv-description">
                Le code identifie l'entrepôt dans toute l'application : lettres, chiffres, « - » et « _ »,
                enregistré en majuscules (exemple : DLA-01).
            </p>
        </div>
    </section>

    @if ($errors->any())
        <div class="inv-flash inv-flash-error" role="alert">
            <strong>L'entrepôt n'a pas été enregistré :</strong>
            <ul class="wh-error-list">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="inv-panel" aria-labelledby="wh-form-title">
        <header class="inv-panel-heading">
            <div>
                <h2 id="wh-form-title">Informations de l'entrepôt</h2>
                <p>Les champs marqués * sont obligatoires.</p>
            </div>
        </header>

        <form
            class="wh-form"
            method="post"
            action="{{ $editing ? url('/inventory/warehouses/'.$warehouse->id) : url('/inventory/warehouses') }}"
            novalidate
        >
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <div class="wh-form-grid">
                <div class="inv-field">
                    <label for="wh-code">Code *</label>
                    <input
                        id="wh-code"
                        name="code"
                        type="text"
                        maxlength="32"
                        required
                        value="{{ old('code', $warehouse?->code) }}"
                        placeholder="DLA-01"
                        autocomplete="off"
                        @error('code') aria-invalid="true" aria-describedby="wh-code-error" @enderror
                    >
                    @error('code')
                        <small class="wh-field-error" id="wh-code-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="inv-field">
                    <label for="wh-name">Nom *</label>
                    <input
                        id="wh-name"
                        name="name"
                        type="text"
                        maxlength="200"
                        required
                        value="{{ old('name', $warehouse?->name) }}"
                        placeholder="Entrepôt de Douala"
                        @error('name') aria-invalid="true" aria-describedby="wh-name-error" @enderror
                    >
                    @error('name')
                        <small class="wh-field-error" id="wh-name-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="inv-field wh-field-wide">
                    <label for="wh-address">Adresse</label>
                    <input
                        id="wh-address"
                        name="address"
                        type="text"
                        maxlength="500"
                        value="{{ old('address', $warehouse?->address) }}"
                        placeholder="Akwa, Douala"
                        @error('address') aria-invalid="true" aria-describedby="wh-address-error" @enderror
                    >
                    @error('address')
                        <small class="wh-field-error" id="wh-address-error">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="wh-default">
                @if ($editing && $warehouse->is_default)
                    <p class="wh-hint">
                        <span class="inv-badge is-confirmed">Par défaut</span>
                        Pour changer d'entrepôt par défaut, modifiez l'entrepôt qui doit le devenir.
                    </p>
                @elseif ($isFirst)
                    <p class="wh-hint">
                        <span class="inv-badge is-confirmed">Par défaut</span>
                        C'est votre premier entrepôt : il deviendra l'entrepôt par défaut.
                    </p>
                @else
                    <label class="wh-checkbox" for="wh-default">
                        <input id="wh-default" name="is_default" type="checkbox" value="1" @checked(old('is_default'))>
                        <span>Faire de cet entrepôt l'entrepôt par défaut</span>
                    </label>
                @endif
            </div>

            <div class="wh-form-actions">
                <a class="inv-button inv-button-ghost" href="{{ url('/inventory/warehouses') }}">Annuler</a>
                <button class="inv-button inv-button-primary" type="submit">
                    {{ $editing ? 'Enregistrer' : 'Créer l\'entrepôt' }}
                </button>
            </div>
        </form>
    </section>
@endsection
