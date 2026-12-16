@extends('layouts.app')

@section('title', __('crm::ui.opportunities.index.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.opportunities.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="crm-opportunities-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.eyebrow') }}</p>
                <h1 id="crm-opportunities-title">{{ __('crm::ui.opportunities.index.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.opportunities.index.description') }}</p>
                <div class="crm-actions">
                    @if ($abilities['opportunities_create'])
                        <a class="button button-primary" href="{{ route('crm.opportunities.create') }}">{{ __('crm::ui.opportunities.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('crm::crm._nav', ['current' => 'opportunities'])

            <section class="crm-panel" aria-labelledby="crm-opportunities-filters-title">
                <h2 id="crm-opportunities-filters-title">{{ __('crm::ui.opportunities.index.filters_title') }}</h2>
                <form class="crm-filters" method="get" action="{{ route('crm.opportunities.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('crm::ui.opportunities.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('crm::ui.opportunities.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-stage">{{ __('crm::ui.opportunities.form.stage') }}</label>
                        <select id="filter-stage" name="stage">
                            <option value="">{{ __('crm::ui.opportunities.index.all_stages') }}</option>
                            @foreach (\Afree\Crm\Domain\OpportunityStage::cases() as $stage)
                                <option value="{{ $stage->value }}" @selected($filters['stage'] === $stage->value)>{{ __('crm::ui.stage.'.$stage->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('crm::ui.opportunities.index.apply') }}</button>
                        <a class="button" href="{{ route('crm.opportunities.index') }}">{{ __('crm::ui.opportunities.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="crm-panel" aria-labelledby="crm-opportunities-list-title">
                <header class="crm-panel-heading">
                    <h2 id="crm-opportunities-list-title">{{ __('crm::ui.opportunities.index.list_title') }}</h2>
                    <span class="crm-count">{{ trans_choice('crm::ui.opportunities.index.count', $opportunities->total(), ['count' => $opportunities->total()]) }}</span>
                </header>

                @if ($opportunities->isEmpty())
                    <div class="crm-empty">
                        <strong>{{ __('crm::ui.opportunities.index.empty') }}</strong>
                        <p>{{ __('crm::ui.opportunities.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('crm::ui.opportunities.form.title') }}</th>
                                    <th scope="col">{{ __('crm::ui.opportunities.show.customer') }}</th>
                                    <th scope="col">{{ __('crm::ui.opportunities.form.stage') }}</th>
                                    <th scope="col">{{ __('crm::ui.opportunities.form.amount') }}</th>
                                    <th scope="col">{{ __('crm::ui.opportunities.form.probability') }}</th>
                                    <th scope="col">{{ __('crm::ui.opportunities.form.expected_close_date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($opportunities as $opportunity)
                                    <tr>
                                        <td><a class="crm-link" href="{{ route('crm.opportunities.show', ['opportunity' => $opportunity->id]) }}">{{ $opportunity->title }}</a></td>
                                        <td>@include('crm::crm._partner', ['partnerId' => $opportunity->partner_id])</td>
                                        <td><span class="crm-stage crm-stage-{{ $opportunity->stage }}">{{ __('crm::ui.stage.'.$opportunity->stage) }}</span></td>
                                        <td>{{ \Afree\Crm\Http\Web\MoneyFormat::display($opportunity->money()->amount(), $opportunity->currency) }}</td>
                                        <td>{{ $opportunity->probability }} %</td>
                                        <td>{{ $opportunity->expected_close_date?->format('d/m/Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('crm::crm._pagination', ['paginator' => $opportunities, 'label' => __('crm::ui.opportunities.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
