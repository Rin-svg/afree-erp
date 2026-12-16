@extends('layouts.app')

@section('title', __('sales::ui.quotes.index.title').' | Afree-ERP')
@section('breadcrumb', __('sales::ui.quotes.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-quotes-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.eyebrow') }}</p>
                <h1 id="sales-quotes-title">{{ __('sales::ui.quotes.index.heading') }}</h1>
                <p class="page-description">{{ __('sales::ui.quotes.index.description') }}</p>
                <div class="sales-actions">
                    @if ($abilities['quotes_create'])
                        <a class="button button-primary" href="{{ route('sales.quotes.create') }}">{{ __('sales::ui.quotes.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('sales::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('sales'))
                <p class="notice notice-error" role="alert">{{ $errors->first('sales') }}</p>
            @endif

            <section class="sales-panel" aria-labelledby="sales-quotes-filters-title">
                <h2 id="sales-quotes-filters-title">{{ __('sales::ui.quotes.index.filters_title') }}</h2>
                <form class="sales-filters" method="get" action="{{ route('sales.quotes.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('sales::ui.quotes.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('sales::ui.quotes.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-status">{{ __('sales::ui.quotes.index.all_statuses') }}</label>
                        <select id="filter-status" name="status">
                            <option value="">{{ __('sales::ui.quotes.index.all_statuses') }}</option>
                            @foreach (\Afree\Sales\Domain\SalesQuoteStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('sales::ui.quote_status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sales-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('sales::ui.quotes.index.apply') }}</button>
                        <a class="button" href="{{ route('sales.quotes.index') }}">{{ __('sales::ui.quotes.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="sales-panel" aria-labelledby="sales-quotes-list-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-quotes-list-title">{{ __('sales::ui.quotes.index.list_title') }}</h2>
                    <span class="sales-count">{{ trans_choice('sales::ui.quotes.index.count', $quotes->total(), ['count' => $quotes->total()]) }}</span>
                </header>

                @if ($quotes->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.quotes.index.empty') }}</strong>
                        <p>{{ __('sales::ui.quotes.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('sales::ui.common.number') }}</th>
                                    <th scope="col">{{ __('sales::ui.quotes.show.customer') }}</th>
                                    <th scope="col">{{ __('sales::ui.quotes.show.valid_until') }}</th>
                                    <th scope="col">{{ __('sales::ui.quotes.show.total') }}</th>
                                    <th scope="col">{{ __('sales::ui.common.status') }}</th>
                                    <th scope="col">{{ __('sales::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($quotes as $quote)
                                    <tr>
                                        <td><a class="sales-link" href="{{ route('sales.quotes.show', ['quote' => $quote->id]) }}">{{ $quote->number }}</a></td>
                                        <td>{{ $quote->customer_name }}</td>
                                        <td>{{ $quote->valid_until?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $quote->total, '0', 2), $quote->currency) }}</td>
                                        <td><span class="sales-status sales-status-{{ $quote->status }}">{{ __('sales::ui.quote_status.'.$quote->status) }}</span></td>
                                        <td>
                                            <div class="sales-row-actions">
                                                <a class="sales-link" href="{{ route('sales.quotes.show', ['quote' => $quote->id]) }}">{{ __('sales::ui.common.view') }}</a>
                                                @if ($abilities['quotes_update'] && $quote->statusEnum()->isEditable())
                                                    <a class="sales-link" href="{{ route('sales.quotes.edit', ['quote' => $quote->id]) }}">{{ __('sales::ui.common.edit') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('sales::_pagination', ['paginator' => $quotes, 'label' => __('sales::ui.quotes.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
