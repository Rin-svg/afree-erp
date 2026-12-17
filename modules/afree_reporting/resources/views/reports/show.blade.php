@extends('layouts.app')

@section('title', $result->name.' | Afree-ERP')
@section('breadcrumb', $result->name)

@section('content')
    <section class="page-section" aria-labelledby="reporting-report-title">
        <header class="page-heading">
            <p class="page-description"><a class="module-link" href="{{ route('reporting.index') }}">← {{ __('reporting::ui.report_back') }}</a></p>
            <h1 id="reporting-report-title">{{ $result->name }}</h1>
            <p class="page-description">{{ $definition->description }}</p>
            <p class="page-description">{{ __('reporting::ui.period', ['from' => $period->fromDate(), 'to' => $period->toDate()]) }} — {{ $currency }}</p>
        </header>

        <section class="page-section">
            <h2>{{ __('reporting::ui.report_filters') }}</h2>
            <form class="settings-form" method="get" action="{{ route('reporting.reports.show', ['code' => $definition->code]) }}">
                <div class="form-field">
                    <label for="report-from">{{ __('reporting::ui.report_from') }}</label>
                    <input id="report-from" name="from" type="date" value="{{ $period->fromDate() }}">
                </div>
                <div class="form-field">
                    <label for="report-to">{{ __('reporting::ui.report_to') }}</label>
                    <input id="report-to" name="to" type="date" value="{{ $period->toDate() }}">
                </div>
                <div class="form-field">
                    <label for="report-currency">{{ __('reporting::ui.report_currency') }}</label>
                    <input id="report-currency" name="currency" type="text" maxlength="3" value="{{ $currency }}">
                </div>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('reporting::ui.report_run') }}</button>
                    @if ($can_export_reports)
                        <a class="button" href="{{ route('reporting.reports.export', ['code' => $definition->code, 'from' => $period->fromDate(), 'to' => $period->toDate(), 'currency' => $currency, 'format' => 'csv']) }}">{{ __('reporting::ui.report_export') }}</a>
                    @endif
                </div>
            </form>
        </section>

        <section class="page-section" aria-labelledby="reporting-result-title">
            <h2 id="reporting-result-title">{{ __('reporting::ui.report_result') }}</h2>

            @if (! $result->available)
                <p class="notice">{{ __('reporting::ui.report_unavailable') }}</p>
            @elseif ($result->rows === [])
                <p class="notice">{{ __('reporting::ui.report_empty') }}</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                @foreach ($result->columns as $column)
                                    <th scope="col">{{ $column['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($result->rows as $row)
                                <tr>
                                    @foreach ($result->columns as $column)
                                        @php($value = $row[$column['key']] ?? '')
                                        <td>{{ is_bool($value) ? ($value ? 'oui' : 'non') : $value }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </section>
@endsection
