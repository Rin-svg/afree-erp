@extends('layouts.app')

@section('title', __('crm::ui.leads.index.title').' | Afree-ERP')
@section('breadcrumb', __('crm::ui.leads.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="crm-leads-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.eyebrow') }}</p>
                <h1 id="crm-leads-title">{{ __('crm::ui.leads.index.heading') }}</h1>
                <p class="page-description">{{ __('crm::ui.leads.index.description') }}</p>
                <div class="crm-actions">
                    @if ($abilities['leads_create'])
                        <a class="button button-primary" href="{{ route('crm.leads.create') }}">{{ __('crm::ui.leads.index.new') }}</a>
                    @endif
                </div>
            </header>

            @include('crm::crm._nav', ['current' => 'leads'])

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="crm-panel" aria-labelledby="crm-leads-filters-title">
                <h2 id="crm-leads-filters-title">{{ __('crm::ui.leads.index.filters_title') }}</h2>
                <form class="crm-filters" method="get" action="{{ route('crm.leads.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('crm::ui.leads.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('crm::ui.leads.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-status">{{ __('crm::ui.leads.form.status') }}</label>
                        <select id="filter-status" name="status">
                            <option value="">{{ __('crm::ui.leads.index.all_statuses') }}</option>
                            @foreach (\Afree\Crm\Domain\LeadStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('crm::ui.status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="filter-source">{{ __('crm::ui.leads.form.source') }}</label>
                        <select id="filter-source" name="source">
                            <option value="">{{ __('crm::ui.leads.index.all_sources') }}</option>
                            @foreach (\Afree\Crm\Domain\LeadSource::cases() as $source)
                                <option value="{{ $source->value }}" @selected($filters['source'] === $source->value)>{{ __('crm::ui.source.'.$source->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('crm::ui.leads.index.apply') }}</button>
                        <a class="button" href="{{ route('crm.leads.index') }}">{{ __('crm::ui.leads.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="crm-panel" aria-labelledby="crm-leads-list-title">
                <header class="crm-panel-heading">
                    <h2 id="crm-leads-list-title">{{ __('crm::ui.leads.index.list_title') }}</h2>
                    <span class="crm-count">{{ trans_choice('crm::ui.leads.index.count', $leads->total(), ['count' => $leads->total()]) }}</span>
                </header>

                @if ($leads->isEmpty())
                    <div class="crm-empty">
                        <strong>{{ __('crm::ui.leads.index.empty') }}</strong>
                        <p>{{ __('crm::ui.leads.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('crm::ui.leads.form.name') }}</th>
                                    <th scope="col">{{ __('crm::ui.leads.form.company_name') }}</th>
                                    <th scope="col">{{ __('crm::ui.leads.form.email') }}</th>
                                    <th scope="col">{{ __('crm::ui.leads.form.source') }}</th>
                                    <th scope="col">{{ __('crm::ui.leads.form.status') }}</th>
                                    <th scope="col">{{ __('crm::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($leads as $lead)
                                    <tr>
                                        <td><a class="crm-link" href="{{ route('crm.leads.show', ['lead' => $lead->id]) }}">{{ $lead->name }}</a></td>
                                        <td>{{ $lead->company_name ?? '—' }}</td>
                                        <td>{{ $lead->email ?? '—' }}</td>
                                        <td>{{ __('crm::ui.source.'.$lead->source) }}</td>
                                        <td><span class="crm-status crm-status-{{ $lead->status }}">{{ __('crm::ui.status.'.$lead->status) }}</span></td>
                                        <td>
                                            <div class="crm-row-actions">
                                                <a class="crm-link" href="{{ route('crm.leads.show', ['lead' => $lead->id]) }}">{{ __('crm::ui.common.view') }}</a>
                                                @if ($abilities['leads_update'] && $lead->isOpen())
                                                    <a class="crm-link" href="{{ route('crm.leads.edit', ['lead' => $lead->id]) }}">{{ __('crm::ui.common.edit') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('crm::crm._pagination', ['paginator' => $leads, 'label' => __('crm::ui.leads.index.pagination')])
                @endif
            </section>
        </section>
    </div>
@endsection
