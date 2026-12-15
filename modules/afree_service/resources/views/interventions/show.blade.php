@extends('layouts.app')

@section('title', $intervention->title.' | Afree-ERP')
@section('breadcrumb', __('service::ui.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/service.css') }}">
@endsection

@section('content')
    <div class="service-page">
        <section class="page-section" aria-labelledby="service-show-title">
            <header class="page-heading">
                <p class="service-eyebrow">{{ __('service::ui.eyebrow') }}</p>
                <h1 id="service-show-title">{{ $intervention->title }}</h1>
                <div class="service-actions">
                    <span class="service-status service-status-{{ $intervention->status->value }}">{{ __('service::ui.status.'.$intervention->status->value) }}</span>
                    <a class="button" href="{{ route('service.interventions.index') }}">{{ __('service::ui.common.back') }}</a>
                    @if ($abilities['update'] && $intervention->status === \Afree\Service\Domain\InterventionStatus::Planned)
                        <a class="button" href="{{ route('service.interventions.edit', ['intervention' => $intervention->id]) }}">{{ __('service::ui.show.edit') }}</a>
                    @endif
                    @if ($abilities['start'] && $intervention->status === \Afree\Service\Domain\InterventionStatus::Planned)
                        <form method="post" action="{{ route('service.interventions.start', ['intervention' => $intervention->id]) }}">@csrf<button class="button button-primary" type="submit">{{ __('service::ui.show.start') }}</button></form>
                    @endif
                    @if ($abilities['cancel'] && in_array($intervention->status, [\Afree\Service\Domain\InterventionStatus::Planned, \Afree\Service\Domain\InterventionStatus::InProgress], true))
                        <form method="post" action="{{ route('service.interventions.cancel', ['intervention' => $intervention->id]) }}" onsubmit="return confirm('{{ __('service::ui.show.cancel_confirm') }}')">@csrf<button class="button" type="submit">{{ __('service::ui.show.cancel') }}</button></form>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="service-panel" aria-labelledby="service-details-title">
                <h2 id="service-details-title">{{ __('service::ui.show.details') }}</h2>
                <dl class="service-detail-grid">
                    <div class="service-detail"><dt>{{ __('service::ui.common.customer') }}</dt><dd>{{ $customerName }}</dd></div>
                    <div class="service-detail"><dt>{{ __('service::ui.common.technician') }}</dt><dd>{{ $technicianName ?? __('service::ui.common.unassigned') }}</dd></div>
                    <div class="service-detail"><dt>{{ __('service::ui.common.date') }}</dt><dd>{{ $intervention->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div class="service-detail"><dt>{{ __('service::ui.show.started_at') }}</dt><dd>{{ $intervention->started_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div class="service-detail"><dt>{{ __('service::ui.show.completed_at') }}</dt><dd>{{ $intervention->completed_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div class="service-detail service-span-two"><dt>{{ __('service::ui.show.description') }}</dt><dd>{{ $intervention->description ?: '—' }}</dd></div>
                    @if ($intervention->completion_summary)
                        <div class="service-detail service-span-two"><dt>{{ __('service::ui.show.completion_summary') }}</dt><dd>{{ $intervention->completion_summary }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($intervention->status === \Afree\Service\Domain\InterventionStatus::InProgress)
                @if ($abilities['work_log'])
                    <section class="service-panel" aria-labelledby="service-work-title">
                        <h2 id="service-work-title">{{ __('service::ui.show.add_work') }}</h2>
                        <form method="post" action="{{ route('service.interventions.work-logs.store', ['intervention' => $intervention->id]) }}">
                            @csrf
                            <div class="service-form-grid">
                                <div class="service-field service-span-two">
                                    <label for="work-description">{{ __('service::ui.show.work_description') }}</label>
                                    <textarea id="work-description" name="description" maxlength="5000" required>{{ old('description') }}</textarea>
                                    @error('description')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <div class="service-field">
                                    <label for="work-duration">{{ __('service::ui.show.duration_minutes') }}</label>
                                    <input id="work-duration" name="duration_minutes" type="number" min="1" max="1440" step="1" value="{{ old('duration_minutes', 60) }}" required>
                                    @error('duration_minutes')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <button class="button button-primary" type="submit">{{ __('service::ui.show.record_work') }}</button>
                        </form>
                    </section>
                @endif

                @if ($abilities['material'])
                    <section class="service-panel" aria-labelledby="service-material-title">
                        <h2 id="service-material-title">{{ __('service::ui.show.materials') }}</h2>
                        <p class="service-note">{{ __('service::ui.show.materials_note') }}</p>
                        <form method="post" action="{{ route('service.interventions.materials.store', ['intervention' => $intervention->id]) }}">
                            @csrf
                            <div class="service-form-grid">
                                <div class="service-field">
                                    <label for="material-label">{{ __('service::ui.show.material_label') }}</label>
                                    <input id="material-label" name="label" type="text" maxlength="160" value="{{ old('label') }}" required>
                                    @error('label')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <div class="service-field">
                                    <label for="material-quantity">{{ __('service::ui.show.material_quantity') }}</label>
                                    <input id="material-quantity" name="quantity" type="number" min="0.001" max="99999999999.999" step="0.001" value="{{ old('quantity') }}" required>
                                    @error('quantity')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <div class="service-field">
                                    <label for="material-unit">{{ __('service::ui.show.material_unit') }}</label>
                                    <input id="material-unit" name="unit" type="text" maxlength="32" value="{{ old('unit') }}">
                                    @error('unit')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <button class="button button-primary" type="submit">{{ __('service::ui.show.record_material') }}</button>
                        </form>
                    </section>
                @endif

                @if ($abilities['complete'])
                    <section class="service-panel" aria-labelledby="service-complete-title">
                        <h2 id="service-complete-title">{{ __('service::ui.show.complete') }}</h2>
                        <p class="service-help">{{ __('service::ui.show.complete_hint') }}</p>
                        <form method="post" action="{{ route('service.interventions.complete', ['intervention' => $intervention->id]) }}">
                            @csrf
                            <div class="service-field">
                                <label for="completion-summary">{{ __('service::ui.show.completion_summary') }}</label>
                                <textarea id="completion-summary" name="completion_summary" maxlength="5000" required>{{ old('completion_summary') }}</textarea>
                                @error('completion_summary')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <button class="button button-primary" type="submit">{{ __('service::ui.show.complete') }}</button>
                        </form>
                    </section>
                @endif
            @endif

            <section class="service-panel" aria-labelledby="service-work-log-title">
                <h2 id="service-work-log-title">{{ __('service::ui.show.work_logs') }}</h2>
                <p class="service-help">{{ __('service::ui.show.minutes_total', ['duration' => $workLogs->sum('duration_minutes')]) }}</p>
                @forelse ($workLogs as $workLog)
                    <article class="service-entry">
                        <small>{{ $workLog->recorded_at->format('d/m/Y H:i') }} · {{ $workLog->duration_minutes }} {{ __('service::ui.common.minutes') }}</small>
                        <p>{{ $workLog->description }}</p>
                    </article>
                @empty
                    <p class="service-empty">{{ __('service::ui.show.no_work') }}</p>
                @endforelse
            </section>

            <section class="service-panel" aria-labelledby="service-materials-title">
                <h2 id="service-materials-title">{{ __('service::ui.show.materials') }}</h2>
                <p class="service-note">{{ __('service::ui.show.materials_note') }}</p>
                @forelse ($materials as $material)
                    <article class="service-entry">
                        <small>{{ $material->recorded_at->format('d/m/Y H:i') }}</small>
                        <p>{{ $material->label }} · {{ $material->quantity }} {{ $material->unit }}</p>
                    </article>
                @empty
                    <p class="service-empty">{{ __('service::ui.show.no_materials') }}</p>
                @endforelse
            </section>

            @if ($intervention->status === \Afree\Service\Domain\InterventionStatus::Completed)
                <section class="service-panel" aria-labelledby="service-approval-title">
                    <h2 id="service-approval-title">{{ __('service::ui.show.approval') }}</h2>
                    @if ($intervention->customer_approved_at)
                        <p role="status">{{ __('service::ui.show.approved_by', ['name' => $intervention->customer_approval_name, 'date' => $intervention->customer_approved_at->format('d/m/Y H:i')]) }}</p>
                    @elseif ($abilities['approve'])
                        <form method="post" action="{{ route('service.interventions.approve', ['intervention' => $intervention->id]) }}">
                            @csrf
                            <div class="service-field">
                                <label for="approver-name">{{ __('service::ui.show.approver_name') }}</label>
                                <input id="approver-name" name="customer_approval_name" type="text" maxlength="160" required>
                                @error('customer_approval_name')<p class="service-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <button class="button button-primary" type="submit">{{ __('service::ui.show.record_approval') }}</button>
                        </form>
                    @endif
                </section>
            @endif
        </section>
    </div>
@endsection
