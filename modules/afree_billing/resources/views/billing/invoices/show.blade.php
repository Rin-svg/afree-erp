@extends('layouts.app')

@section('title', $invoice->number.' | Afree-ERP')
@section('breadcrumb', __('billing::ui.invoices.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-invoice-show-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ __('billing::ui.invoices.title') }}</p>
                <h1 id="billing-invoice-show-title">{{ $invoice->number }}</h1>
                <p class="billing-subtitle">
                    <span class="billing-status billing-status-{{ $invoice->status }}">{{ __('billing::ui.invoices.statuses.'.$invoice->status) }}</span>
                    <strong>{{ \Afree\Billing\Http\Web\MoneyFormat::display($invoice->money()->amount(), $invoice->currency) }}</strong>
                </p>
                <div class="billing-actions">
                    <a class="button" href="{{ route('billing.invoices.index') }}">{{ __('billing::ui.common.back_to_invoices') }}</a>
                </div>
            </header>

            @include('billing::billing._nav', ['current' => 'invoices'])

            @if (session('status'))<p class="notice notice-success" role="status">{{ session('status') }}</p>@endif
            @if ($errors->has('billing'))<p class="notice notice-error" role="alert">{{ $errors->first('billing') }}</p>@endif

            <section class="billing-panel" aria-labelledby="billing-invoice-information-title">
                <h2 id="billing-invoice-information-title">{{ __('billing::ui.invoices.information') }}</h2>
                <dl class="billing-details">
                    <div><dt>{{ __('billing::ui.invoices.type') }}</dt><dd>{{ __('billing::ui.invoices.types.'.$invoice->source_type) }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.counterparty') }}</dt><dd>{{ $invoice->counterparty_name }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.source_order') }}</dt><dd>{{ $invoice->source_order_id }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.quantity_basis') }}</dt><dd>{{ __('billing::ui.invoices.bases.'.$invoice->quantity_basis) }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.issued_on') }}</dt><dd>{{ $invoice->issued_on?->format('d/m/Y') ?? __('billing::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.due_on') }}</dt><dd>{{ $invoice->due_on->format('d/m/Y') }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.subtotal') }}</dt><dd>{{ \Afree\Billing\Http\Web\MoneyFormat::display((string) $invoice->subtotal, $invoice->currency) }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.tax_total') }}</dt><dd>{{ \Afree\Billing\Http\Web\MoneyFormat::display((string) $invoice->tax_total, $invoice->currency) }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.paid') }}</dt><dd>{{ \Afree\Billing\Http\Web\MoneyFormat::display($paidAmount->amount(), $invoice->currency) }}</dd></div>
                    <div><dt>{{ __('billing::ui.invoices.balance') }}</dt><dd>{{ \Afree\Billing\Http\Web\MoneyFormat::display($balance->amount(), $invoice->currency) }}</dd></div>
                </dl>
            </section>

            <section class="billing-panel" aria-labelledby="billing-invoice-lines-title">
                <h2 id="billing-invoice-lines-title">{{ __('billing::ui.invoices.lines') }}</h2>
                <div class="table-scroll">
                    <table>
                        <thead><tr>
                            <th scope="col">{{ __('billing::ui.lines.name') }}</th>
                            <th scope="col">{{ __('billing::ui.invoices.quantity') }}</th>
                            <th scope="col">{{ __('billing::ui.lines.unit_price') }}</th>
                            <th scope="col">{{ __('billing::ui.invoices.subtotal') }}</th>
                            <th scope="col">{{ __('billing::ui.invoices.tax_total') }}</th>
                            <th scope="col">{{ __('billing::ui.invoices.total') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($lines as $line)
                                <tr>
                                    <td>{{ $line->description }}</td>
                                    <td>{{ $line->quantity }}</td>
                                    <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display((string) $line->unit_price, $invoice->currency) }}</td>
                                    <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display((string) $line->subtotal, $invoice->currency) }}</td>
                                    <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display((string) $line->tax_total, $invoice->currency) }}</td>
                                    <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display((string) $line->total, $invoice->currency) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($invoice->status === 'draft' && $abilities['invoices_validate'])
                <section class="billing-panel">
                    <h2>{{ __('billing::ui.invoices.validate_title') }}</h2>
                    <form method="post" action="{{ route('billing.invoices.validate', ['invoice' => $invoice->id]) }}">
                        @csrf
                        <button class="button button-primary" type="submit">{{ __('billing::ui.invoices.validate_submit') }}</button>
                    </form>
                </section>
            @endif

            @if ($invoice->status === 'validated' && $abilities['payments_create'] && $balance->isPositive())
                <section class="billing-panel" aria-labelledby="billing-invoice-payment-title">
                    <h2 id="billing-invoice-payment-title">{{ __('billing::ui.invoices.payment_title') }}</h2>
                    <form class="billing-stack-form" method="post" action="{{ route('billing.invoices.payments.store', ['invoice' => $invoice->id]) }}">
                        @csrf
                        <div class="billing-form-grid">
                            <div class="form-field">
                                <label for="payment-amount">{{ __('billing::ui.invoices.payment_amount') }}</label>
                                <input id="payment-amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $balance->amount() }}" required value="{{ old('amount', $balance->amount()) }}">
                            </div>
                            <div class="form-field">
                                <label for="payment-method">{{ __('billing::ui.invoices.payment_method') }}</label>
                                <select id="payment-method" name="method" required>
                                    @foreach (['cash', 'bank_transfer', 'mobile_money', 'cheque', 'other'] as $method)
                                        <option value="{{ $method }}" @selected(old('method') === $method)>{{ __('billing::ui.invoices.methods.'.$method) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="payment-date">{{ __('billing::ui.invoices.payment_date') }}</label>
                                <input id="payment-date" name="received_on" type="date" value="{{ old('received_on', now()->toDateString()) }}">
                            </div>
                            <div class="form-field">
                                <label for="payment-reference">{{ __('billing::ui.invoices.payment_reference') }}</label>
                                <input id="payment-reference" name="reference" type="text" maxlength="120" value="{{ old('reference') }}">
                            </div>
                        </div>
                        <button class="button button-primary" type="submit">{{ __('billing::ui.invoices.payment_submit') }}</button>
                    </form>
                </section>
            @endif

            <section class="billing-panel" aria-labelledby="billing-invoice-payments-title">
                <h2 id="billing-invoice-payments-title">{{ __('billing::ui.invoices.payments') }}</h2>
                @if ($payments->isEmpty())
                    <div class="billing-empty"><strong>{{ __('billing::ui.invoices.no_payments') }}</strong></div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead><tr>
                                <th scope="col">{{ __('billing::ui.invoices.payment_number') }}</th>
                                <th scope="col">{{ __('billing::ui.invoices.payment_date') }}</th>
                                <th scope="col">{{ __('billing::ui.invoices.payment_method') }}</th>
                                <th scope="col">{{ __('billing::ui.invoices.payment_reference') }}</th>
                                <th scope="col">{{ __('billing::ui.invoices.payment_amount') }}</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    <tr>
                                        <td>{{ $payment->number }}</td>
                                        <td>{{ $payment->received_on->format('d/m/Y') }}</td>
                                        <td>{{ __('billing::ui.invoices.methods.'.$payment->method) }}</td>
                                        <td>{{ $payment->reference ?? '—' }}</td>
                                        <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display($payment->money()->amount(), $payment->currency) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </section>
    </div>
@endsection
