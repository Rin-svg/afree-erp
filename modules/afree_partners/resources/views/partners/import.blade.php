@extends('layouts.app')

@section('title', __('partners::ui.import.title').' | Afree-ERP')
@section('breadcrumb', __('partners::ui.import.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/partners.css') }}">
@endsection

@section('content')
    <div class="partners-page">
        <section class="page-section" aria-labelledby="partners-import-title">
            <header class="page-heading">
                <p class="partners-eyebrow">{{ __('partners::ui.eyebrow') }}</p>
                <h1 id="partners-import-title">{{ __('partners::ui.import.heading') }}</h1>
                <p class="page-description">{{ __('partners::ui.import.description') }}</p>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('file'))
                <p class="notice notice-error" role="alert">{{ $errors->first('file') }}</p>
            @endif
            @if ($errors->has('partner'))
                <p class="notice notice-error" role="alert">{{ $errors->first('partner') }}</p>
            @endif

            @if ($report !== null)
                <section class="partners-panel" aria-labelledby="partners-import-report-title">
                    <h2 id="partners-import-report-title">{{ __('partners::ui.import.report_title') }}</h2>
                    <dl class="partners-details">
                        <div>
                            <dt>{{ __('partners::ui.import.imported') }}</dt>
                            <dd>{{ $report['imported'] ?? 0 }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('partners::ui.import.rejected') }}</dt>
                            <dd>{{ $report['rejected'] ?? 0 }}</dd>
                        </div>
                    </dl>

                    @if (($report['errors'] ?? []) !== [])
                        <h3>{{ __('partners::ui.import.errors_title') }}</h3>
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('partners::ui.import.errors_title') }}</th>
                                        <th scope="col">{{ __('partners::ui.import.reason') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($report['errors'] as $error)
                                        <tr>
                                            <td>{{ __('partners::ui.import.line', ['line' => $error['line'] ?? '']) }}</td>
                                            <td>{{ $error['message'] ?? '' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="partners-empty-line">{{ __('partners::ui.import.no_errors') }}</p>
                    @endif
                </section>
            @endif

            <section class="partners-panel" aria-labelledby="partners-import-form-title">
                <h2 id="partners-import-form-title">{{ __('partners::ui.import.file') }}</h2>
                <p class="field-hint">{{ __('partners::ui.import.columns_description') }}</p>
                <form class="settings-form partners-form" method="post" action="{{ route('partners.import.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-field">
                        <label for="import-file">{{ __('partners::ui.import.file') }}</label>
                        <input id="import-file" name="file" type="file" accept=".csv,text/csv" required>
                        <p class="field-hint">{{ __('partners::ui.import.file_hint') }}</p>
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit">{{ __('partners::ui.import.submit') }}</button>
                        <a class="button" href="{{ route('partners.index') }}">{{ __('partners::ui.import.cancel') }}</a>
                    </div>
                </form>
            </section>
        </section>
    </div>
@endsection
