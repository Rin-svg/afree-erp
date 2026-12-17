@extends('layouts.app')

@section('title', 'Nouvelle commande d’achat | Afree-ERP')
@section('breadcrumb', 'Nouvelle commande d’achat')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="purchase-order-create-title">
            <header class="page-heading">
                <p class="billing-eyebrow">Achats</p>
                <h1 id="purchase-order-create-title">Créer une commande d’achat</h1>
                <p class="page-description">La commande est créée en brouillon. Un autre utilisateur devra l’approuver avant la réception.</p>
            </header>

            @if ($errors->has('purchase') || $errors->has('lines'))
                <p class="notice notice-error" role="alert">{{ $errors->first('purchase') ?: $errors->first('lines') }}</p>
            @endif

            <form class="settings-form billing-form" method="post" action="{{ route('purchase.orders.store') }}">
                @csrf
                <div class="form-field">
                    <label for="purchase-reference">Référence de la commande</label>
                    <input id="purchase-reference" name="reference" type="text" maxlength="32" required value="{{ old('reference') }}" placeholder="Ex. BC-2026-001">
                    @error('reference')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="billing-form-grid">
                    <div class="form-field">
                        <label for="purchase-supplier">Fournisseur</label>
                        <select id="purchase-supplier" name="supplier_id" required>
                            <option value="">— Choisir un fournisseur —</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @if ($suppliers === [])
                            <p class="field-hint">Aucun fournisseur actif. Créez-en un dans Partenaires (case « Fournisseur » cochée).</p>
                        @endif
                        @error('supplier_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="purchase-expected">Date de livraison prévue</label>
                        <input id="purchase-expected" name="expected_delivery_on" type="date" value="{{ old('expected_delivery_on') }}">
                        @error('expected_delivery_on')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="purchase-currency">Devise</label>
                        <input id="purchase-currency" name="currency" type="text" maxlength="3" value="{{ old('currency', 'XAF') }}">
                        @error('currency')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>

                <h2>Lignes de la commande</h2>
                <p class="field-hint">Remplissez au moins la première ligne. Laissez les suivantes vides si inutiles.</p>
                @foreach ([0, 1, 2] as $i)
                    <fieldset class="billing-panel" style="margin-bottom:12px;">
                        <legend>Ligne {{ $i + 1 }}</legend>
                        <div class="billing-form-grid">
                            <div class="form-field">
                                <label for="purchase-line-product-{{ $i }}">Produit (facultatif)</label>
                                <select id="purchase-line-product-{{ $i }}" name="lines[{{ $i }}][product_id]">
                                    <option value="">— Aucun produit —</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected((string) old('lines.'.$i.'.product_id') === $product->id)>{{ $product->sku }} — {{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="purchase-line-desc-{{ $i }}">Désignation</label>
                                <input id="purchase-line-desc-{{ $i }}" name="lines[{{ $i }}][description]" type="text" maxlength="500" value="{{ old('lines.'.$i.'.description') }}" placeholder="Ex. Sac de riz 25 kg">
                            </div>
                            <div class="form-field">
                                <label for="purchase-line-qty-{{ $i }}">Quantité</label>
                                <input id="purchase-line-qty-{{ $i }}" name="lines[{{ $i }}][quantity_ordered]" type="number" min="0.001" step="0.001" value="{{ old('lines.'.$i.'.quantity_ordered') }}">
                            </div>
                            <div class="form-field">
                                <label for="purchase-line-price-{{ $i }}">Prix unitaire</label>
                                <input id="purchase-line-price-{{ $i }}" name="lines[{{ $i }}][unit_price]" type="text" inputmode="decimal" value="{{ old('lines.'.$i.'.unit_price') }}" placeholder="0.00">
                            </div>
                        </div>
                    </fieldset>
                @endforeach

                <div class="form-field">
                    <label for="purchase-notes">Notes</label>
                    <textarea id="purchase-notes" name="notes" rows="3" maxlength="2000">{{ old('notes') }}</textarea>
                </div>

                <div class="form-actions">
                    <button class="button button-primary" type="submit">Créer la commande</button>
                    <a class="button" href="{{ route('purchase.orders.index') }}">Annuler</a>
                </div>
            </form>
        </section>
    </div>
@endsection
