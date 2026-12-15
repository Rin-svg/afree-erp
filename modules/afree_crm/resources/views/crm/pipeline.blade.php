@extends('layouts.app')

@section('title', __('crm::ui.pipeline.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.pipeline.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="crm-pipeline-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.eyebrow') }}</p>
                <h1 id="crm-pipeline-title">{{ __('crm::ui.pipeline.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.pipeline.description') }}</p>
                <div class="crm-actions">
                    @if ($abilities['opportunities_create'])
                        <a class="button button-primary" href="{{ route('crm.opportunities.create') }}">{{ __('crm::ui.pipeline.new_opportunity') }}</a>
                    @endif
                    @if ($abilities['leads_create'])
                        <a class="button" href="{{ route('crm.leads.create') }}">{{ __('crm::ui.pipeline.new_lead') }}</a>
                    @endif
                </div>
            </header>

            @include('crm::crm._nav', ['current' => 'pipeline'])

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <div class="crm-board" role="list" aria-label="{{ __('crm::ui.pipeline.board_label') }}">
                @foreach ($columns as $stage => $cards)
                    <section class="crm-column crm-column-{{ $stage }}" role="listitem" aria-labelledby="crm-column-{{ $stage }}">
                        <header class="crm-column-heading">
                            <h2 id="crm-column-{{ $stage }}">{{ __('crm::ui.stage.'.$stage) }}</h2>
                            <span class="crm-count">{{ $summary[$stage]['count'] }}</span>
                        </header>
                        @foreach ($summary[$stage]['totals'] as $total)
                            <dl class="crm-column-totals">
                                <div><dt>{{ __('crm::ui.pipeline.total') }}</dt><dd>{{ \Afree\Crm\Http\Web\MoneyFormat::display($total['amount'], $total['currency']) }}</dd></div>
                                <div><dt>{{ __('crm::ui.pipeline.weighted') }}</dt><dd>{{ \Afree\Crm\Http\Web\MoneyFormat::display($total['weighted_amount'], $total['currency']) }}</dd></div>
                            </dl>
                        @endforeach

                        @forelse ($cards as $opportunity)
                            <article class="crm-card">
                                <a class="crm-card-title" href="{{ route('crm.opportunities.show', ['opportunity' => $opportunity->id]) }}">{{ $opportunity->title }}</a>
                                <p class="crm-card-partner">@include('crm::crm._partner', ['partnerId' => $opportunity->partner_id])</p>
                                <p class="crm-card-amount">{{ \Afree\Crm\Http\Web\MoneyFormat::display($opportunity->money()->amount(), $opportunity->currency) }} <span class="crm-muted">· {{ $opportunity->probability }} %</span></p>
                                <p class="crm-card-date">
                                    @if ($opportunity->expected_close_date)
                                        {{ __('crm::ui.pipeline.close_date', ['date' => $opportunity->expected_close_date->format('d/m/Y')]) }}
                                    @else
                                        {{ __('crm::ui.pipeline.no_close_date') }}
                                    @endif
                                </p>
                            </article>
                        @empty
                            <p class="crm-empty-line">{{ __('crm::ui.pipeline.column_empty') }}</p>
                        @endforelse

                        @if ($summary[$stage]['count'] > $cards->count())
                            <p class="crm-muted">{{ __('crm::ui.pipeline.more', ['count' => $cards->count()]) }}</p>
                        @endif
                    </section>
                @endforeach
            </div>

            <section class="crm-panel" aria-labelledby="crm-closed-title">
                <h2 id="crm-closed-title">{{ __('crm::ui.pipeline.closed_title') }}</h2>
                <div class="crm-closed">
                    <div class="crm-closed-item crm-closed-won">
                        <strong>{{ trans_choice('crm::ui.pipeline.won', $summary['won']['count'], ['count' => $summary['won']['count']]) }}</strong>
                        @foreach ($summary['won']['totals'] as $total)
                            <span>{{ \Afree\Crm\Http\Web\MoneyFormat::display($total['amount'], $total['currency']) }}</span>
                        @endforeach
                    </div>
                    <div class="crm-closed-item crm-closed-lost">
                        <strong>{{ trans_choice('crm::ui.pipeline.lost', $summary['lost']['count'], ['count' => $summary['lost']['count']]) }}</strong>
                    </div>
                </div>
            </section>
        </section>
    </div>
@endsection
