@extends('layouts.app')

@section('title', __('billing::ui.invoices.create.title').' | Afree-ERP')
@section('breadcrumb', __('billing::ui.invoices.create.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-invoice-create-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ __('billing::ui.eyebrow') }}</p>
                <h1 id="billing-invoice-create-title">{{ __('billing::ui.invoices.create.heading') }}</h1>
                <p class="page-description">{{ __('billing::ui.invoices.create.description') }}</p>
            </header>

            @include('billing::billing._nav', ['current' => 'invoices'])

            @if ($errors->has('billing'))
                <p class="notice notice-error" role="alert">{{ $errors->first('billing') }}</p>
            @endif

            <section class="billing-panel">
                <form class="billing-stack-form" method="post" action="{{ route('billing.invoices.store') }}">
                    @csrf
                    <div class="billing-form-grid">
                        <div class="form-field">
                            <label for="source-type">{{ __('billing::ui.invoices.type') }}</label>
                            <select id="source-type" name="source_type" required>
                                <option value="customer" @selected(old('source_type', $sourceType) === 'customer')>{{ __('billing::ui.invoices.types.customer') }}</option>
                                <option value="supplier" @selected(old('source_type', $sourceType) === 'supplier')>{{ __('billing::ui.invoices.types.supplier') }}</option>
                            </select>
                            @error('source_type')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="source-order-id">{{ __('billing::ui.invoices.source_order_id') }}</label>
                            <input id="source-order-id" name="source_order_id" type="text" pattern="[0-9a-fA-F-]{36}" required value="{{ old('source_order_id', $sourceOrderId) }}">
                            <p class="field-hint">{{ __('billing::ui.invoices.source_hint') }}</p>
                            @error('source_order_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="quantity-basis">{{ __('billing::ui.invoices.quantity_basis') }}</label>
                            <select id="quantity-basis" name="quantity_basis">
                                <option value="delivered" @selected(old('quantity_basis', $defaultBasis) === 'delivered')>{{ __('billing::ui.invoices.bases.delivered') }}</option>
                                <option value="ordered" @selected(old('quantity_basis', $defaultBasis) === 'ordered')>{{ __('billing::ui.invoices.bases.ordered') }}</option>
                            </select>
                            <p class="field-hint">{{ __('billing::ui.invoices.quantity_basis_hint') }}</p>
                            @error('quantity_basis')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="due-on">{{ __('billing::ui.invoices.due_on') }}</label>
                            <input id="due-on" name="due_on" type="date" required value="{{ old('due_on', now()->addDays(30)->toDateString()) }}">
                            @error('due_on')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="form-field">
                        <label for="invoice-notes">{{ __('billing::ui.invoices.notes') }}</label>
                        <textarea id="invoice-notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea>
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit">{{ __('billing::ui.invoices.create.submit') }}</button>
                        <a class="button" href="{{ route('billing.invoices.index') }}">{{ __('billing::ui.common.back_to_invoices') }}</a>
                    </div>
                </form>
            </section>
        </section>
    </div>
@endsection
