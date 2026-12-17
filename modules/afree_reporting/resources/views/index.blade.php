@extends('layouts.app')

@section('title', __('reporting::ui.title').' | Afree-ERP')
@section('breadcrumb', __('reporting::ui.title'))

@section('content')
    <section class="page-section" aria-labelledby="reporting-title">
        <header class="page-heading">
            <h1 id="reporting-title">{{ __('reporting::ui.heading') }}</h1>
            <p class="page-description">{{ __('reporting::ui.description') }}</p>
            <p class="page-description">{{ __('reporting::ui.period', ['from' => $period->fromDate(), 'to' => $period->toDate()]) }}</p>
        </header>

        <h2>{{ __('reporting::ui.kpis') }}</h2>
        <div class="card-grid" aria-label="{{ __('reporting::ui.kpis') }}">
            @foreach ($kpis as $kpi)
                <article class="stat-card" data-kpi="{{ $kpi->code }}">
                    <div class="stat-top">
                        <span class="stat-label">{{ $kpi->label }}</span>
                    </div>
                    @if ($kpi->status === 'ok')
                        <strong class="stat-value">{{ $kpi->value }} {{ $kpi->unit }}</strong>
                        <small class="stat-note">{{ __('reporting::ui.source', ['module' => $kpi->module]) }}</small>
                    @else
                        <strong class="stat-value">{{ __('reporting::ui.unavailable') }}</strong>
                        <small class="stat-note">{{ __('reporting::ui.unavailable_note', ['module' => $kpi->module]) }}</small>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <section class="page-section" aria-labelledby="reporting-reports-title">
        <h2 id="reporting-reports-title">{{ __('reporting::ui.reports') }}</h2>
        @forelse ($reports as $report)
            <article class="stat-card">
                <strong>{{ $report->name }}</strong>
                <p class="stat-note">{{ $report->description }}</p>
                @if ($can_run_reports)
                    <p><a class="module-link" href="{{ route('reporting.reports.show', ['code' => $report->code]) }}">{{ __('reporting::ui.report_launch') }} →</a></p>
                @else
                    <small class="stat-note">{{ __('reporting::ui.report_api', ['code' => $report->code]) }}</small>
                @endif
            </article>
        @empty
            <p>{{ __('reporting::ui.empty_reports') }}</p>
        @endforelse
    </section>
@endsection
