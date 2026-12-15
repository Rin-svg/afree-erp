@extends('layouts.app')

@section('title', __('service::ui.index.title').' | Afree-ERP')
@section('breadcrumb', __('service::ui.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/service.css') }}">
@endsection

@section('content')
    <div class="service-page">
        <section class="page-section" aria-labelledby="service-index-title">
            <header class="page-heading">
                <p class="service-eyebrow">{{ __('service::ui.eyebrow') }}</p>
                <h1 id="service-index-title">{{ __('service::ui.index.heading') }}</h1>
                <p class="page-description">{{ __('service::ui.index.description') }}</p>
                @if ($abilities['create'])
                    <div class="service-actions">
                        <a class="button button-primary" href="{{ route('service.interventions.create') }}">{{ __('service::ui.index.new') }}</a>
                    </div>
                @endif
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="service-panel" aria-labelledby="service-filter-title">
                <h2 id="service-filter-title">{{ __('service::ui.index.search') }}</h2>
                <form class="service-filters" method="get" action="{{ route('service.interventions.index') }}">
                    <div class="service-field">
                        <label for="service-q">{{ __('service::ui.index.search') }}</label>
                        <input id="service-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="160" placeholder="{{ __('service::ui.index.search_placeholder') }}">
                    </div>
                    <div class="service-field">
                        <label for="service-status">{{ __('service::ui.index.status') }}</label>
                        <select id="service-status" name="status">
                            <option value="">{{ __('service::ui.index.all_statuses') }}</option>
                            @foreach (\Afree\Service\Domain\InterventionStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('service::ui.status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="service-actions">
                        <button class="button button-primary" type="submit">{{ __('service::ui.index.apply') }}</button>
                        <a class="button" href="{{ route('service.interventions.index') }}">{{ __('service::ui.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="service-panel" aria-labelledby="service-list-title">
                <h2 id="service-list-title">{{ __('service::ui.index.list_title') }}</h2>
                @if ($interventions->isEmpty())
                    <div class="service-empty">
                        <strong>{{ __('service::ui.index.empty') }}</strong>
                        <p>{{ __('service::ui.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="service-table-wrap">
                        <table class="service-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('service::ui.index.title_column') }}</th>
                                    <th scope="col">{{ __('service::ui.common.customer') }}</th>
                                    <th scope="col">{{ __('service::ui.common.date') }}</th>
                                    <th scope="col">{{ __('service::ui.common.technician') }}</th>
                                    <th scope="col">{{ __('service::ui.index.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($interventions as $intervention)
                                    <tr>
                                        <td><a class="service-link" href="{{ route('service.interventions.show', ['intervention' => $intervention->id]) }}">{{ $intervention->title }}</a></td>
                                        <td>{{ $partnerNames[$intervention->partner_id] ?? __('service::ui.common.unknown_customer') }}</td>
                                        <td>{{ $intervention->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $intervention->technician_id ?? __('service::ui.common.unassigned') }}</td>
                                        <td><span class="service-status service-status-{{ $intervention->status->value }}">{{ __('service::ui.status.'.$intervention->status->value) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $interventions->links() }}
                @endif
            </section>
        </section>
    </div>
@endsection
