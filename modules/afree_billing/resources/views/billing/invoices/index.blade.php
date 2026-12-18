@extends('layouts.app')

@section('title', __('billing::ui.invoices.index.title').' | Afree-ERP')
@section('breadcrumb', __('billing::ui.invoices.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-invoices-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ __('billing::ui.eyebrow') }}</p>
                <h1 id="billing-invoices-title">{{ __('billing::ui.invoices.index.heading') }}</h1>
                <p class="page-description">{{ __('billing::ui.invoices.index.description') }}</p>
                <div class="billing-actions">
                    @if ($abilities['invoices_create'])
                        <a class="button button-primary" href="{{ route('billing.invoices.create') }}">{{ __('billing::ui.invoices.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('billing::billing._nav', ['current' => 'invoices'])

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="billing-panel" aria-labelledby="billing-invoices-list-title">
                <header class="billing-panel-heading">
                    <h2 id="billing-invoices-list-title">{{ __('billing::ui.invoices.index.list_title') }}</h2>
                    <span class="billing-count">{{ trans_choice('billing::ui.invoices.index.count', $invoices->total(), ['count' => $invoices->total()]) }}</span>
                </header>

                @if ($invoices->isEmpty())
                    <div class="billing-empty">
                        <strong>{{ __('billing::ui.invoices.index.empty') }}</strong>
                        <p>{{ __('billing::ui.invoices.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('billing::ui.invoices.number') }}</th>
                                    <th scope="col">{{ __('billing::ui.invoices.type') }}</th>
                                    <th scope="col">{{ __('billing::ui.invoices.counterparty') }}</th>
                                    <th scope="col">{{ __('billing::ui.invoices.issued_on') }}</th>
                                    <th scope="col">{{ __('billing::ui.invoices.total') }}</th>
                                    <th scope="col">{{ __('billing::ui.invoices.status') }}</th>
                                    <th scope="col">{{ __('billing::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoices as $invoice)
                                    <tr>
                                        <td><a class="billing-link" href="{{ route('billing.invoices.show', ['invoice' => $invoice->id]) }}">{{ $invoice->number }}</a></td>
                                        <td>{{ __('billing::ui.invoices.types.'.$invoice->source_type) }}</td>
                                        <td>{{ $invoice->counterparty_name }}</td>
                                        <td>{{ $invoice->issued_on?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display($invoice->money()->amount(), $invoice->currency) }}</td>
                                        <td><span class="billing-status billing-status-{{ $invoice->status }}">{{ __('billing::ui.invoices.statuses.'.$invoice->status) }}</span></td>
                                        <td><a class="billing-link" href="{{ route('billing.invoices.show', ['invoice' => $invoice->id]) }}">{{ __('billing::ui.common.view') }}</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('billing::billing._pagination', ['paginator' => $invoices, 'label' => __('billing::ui.invoices.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
