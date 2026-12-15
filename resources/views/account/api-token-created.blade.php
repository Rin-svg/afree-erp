@extends('layouts.app')

@section('title', 'Jeton API créé | Afree-ERP')
@section('breadcrumb', 'Jeton API créé')

@section('content')
    <section aria-labelledby="token-created-title">
        <h1 id="token-created-title">Jeton créé</h1>
        <p>Copiez-le maintenant : il ne sera plus affiché. Ne le partagez pas et ne l’ajoutez pas à un dépôt ou à un journal.</p>
        <label for="plain-text-token">Secret du jeton</label>
        <textarea id="plain-text-token" rows="4" readonly autocomplete="off">{{ $plainTextToken }}</textarea>
        <p><a href="{{ route('account.api-tokens') }}">Retour à mes jetons API</a></p>
    </section>
@endsection
