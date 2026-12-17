@extends('layouts.app')

@section('title', $opportunity->title.' | Afree-ERP')
@section('breadcrumb', __('crm::ui.opportunities.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="opportunity-show-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.opportunities.show.title') }}</p>
                <h1 id="opportunity-show-title">{{ $opportunity->title }}</h1>
                <p class="crm-subtitle">
                    <span class="crm-stage crm-stage-{{ $opportunity->stage }}">{{ __('crm::ui.stage.'.$opportunity->stage) }}</span>
                    <strong>{{ \Afree\Crm\Http\Web\MoneyFormat::display($opportunity->money()->amount(), $opportunity->currency) }}</strong>
                    <span class="crm-muted">· {{ $opportunity->probability }} %</span>
                </p>
                <div class="crm-actions">
                    @if ($abilities['opportunities_update'] && $opportunity->isOpen())
                        <a class="button button-primary" href="{{ route('crm.opportunities.edit', ['opportunity' => $opportunity->id]) }}">{{ __('crm::ui.opportunities.show.edit') }}</a>
                    @endif
                    <a class="button" href="{{ route('crm.index') }}">{{ __('crm::ui.opportunities.show.back') }}</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('crm'))
                <p class="notice notice-error" role="alert">{{ $errors->first('crm') }}</p>
            @endif
            @if (! $opportunity->isOpen())
                <p class="notice">{{ __('crm::ui.opportunities.show.closed_notice') }}</p>
            @endif
            @if ($opportunity->stage === 'won' && \Illuminate\Support\Facades\Route::has('sales.quotes.index'))
                <p class="notice">
                    {{ __('crm::ui.opportunities.show.quote_prepared') }}
                    <a class="crm-link" href="{{ route('sales.quotes.index') }}">{{ __('crm::ui.opportunities.show.open_quotes') }}</a>
                </p>
            @endif

            @if ($opportunity->isOpen())
                <ol class="crm-stepper" aria-label="{{ __('crm::ui.opportunities.show.stage_label') }}">
                    @foreach (\Afree\Crm\Domain\OpportunityStage::openStages() as $stage)
                        <li class="crm-step @if ($stage->value === $opportunity->stage) crm-step-current @endif">
                            @if ($stage->value === $opportunity->stage)
                                <span aria-current="step">{{ __('crm::ui.stage.'.$stage->value) }}</span>
                            @elseif ($abilities['opportunities_update'])
                                <form class="crm-inline-form" method="post" action="{{ route('crm.opportunities.stage', ['opportunity' => $opportunity->id]) }}">
                                    @csrf
                                    <input type="hidden" name="stage" value="{{ $stage->value }}">
                                    <button class="crm-step-button" type="submit" title="{{ __('crm::ui.opportunities.show.move_to', ['stage' => __('crm::ui.stage.'.$stage->value)]) }}">{{ __('crm::ui.stage.'.$stage->value) }}</button>
                                </form>
                            @else
                                <span>{{ __('crm::ui.stage.'.$stage->value) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif

            <section class="crm-panel" aria-labelledby="opportunity-information-title">
                <h2 id="opportunity-information-title">{{ __('crm::ui.opportunities.show.information') }}</h2>
                <dl class="crm-details">
                    <div><dt>{{ __('crm::ui.common.owner') }}</dt><dd>{{ $users[$opportunity->owner_user_id]['name'] ?? __('crm::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('crm::ui.opportunities.show.customer') }}</dt><dd>@include('crm::crm._partner', ['partnerId' => $opportunity->partner_id])</dd></div>
                    @if ($lead)
                        <div><dt>{{ __('crm::ui.opportunities.form.lead') }}</dt><dd>
                            @if ($abilities['leads_read'])
                                <a class="crm-link" href="{{ route('crm.leads.show', ['lead' => $lead->id]) }}">{{ $lead->name }}</a>
                            @else
                                {{ $lead->name }}
                            @endif
                        </dd></div>
                    @endif
                    <div><dt>{{ __('crm::ui.opportunities.show.weighted_amount') }}</dt><dd>{{ \Afree\Crm\Http\Web\MoneyFormat::display($opportunity->weightedMoney()->amount(), $opportunity->currency) }}</dd></div>
                    <div><dt>{{ __('crm::ui.opportunities.form.expected_close_date') }}</dt><dd>{{ $opportunity->expected_close_date?->format('d/m/Y') ?? __('crm::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('crm::ui.opportunities.form.notes') }}</dt><dd class="crm-prewrap">{{ $opportunity->notes ?? __('crm::ui.common.not_provided') }}</dd></div>
                    @if ($opportunity->closed_at)
                        <div><dt>{{ __('crm::ui.opportunities.show.closed_at') }}</dt><dd>{{ $opportunity->closed_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($opportunity->lost_reason)
                        <div><dt>{{ __('crm::ui.opportunities.show.lost_reason') }}</dt><dd>{{ $opportunity->lost_reason }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($abilities['opportunities_close'] && $opportunity->isOpen())
                <div class="crm-split">
                    <section class="crm-panel" aria-labelledby="opportunity-win-title">
                        <h2 id="opportunity-win-title">{{ __('crm::ui.opportunities.show.win_title') }}</h2>
                        <p class="field-hint">{{ __('crm::ui.opportunities.show.win_hint') }}</p>
                        <form class="crm-stack-form" method="post" action="{{ route('crm.opportunities.win', ['opportunity' => $opportunity->id]) }}">
                            @csrf
                            @if ($opportunity->partner_id === null)
                                <div class="form-field">
                                    <label for="win-partner">{{ __('crm::ui.opportunities.form.partner_id') }}</label>
                                    <select id="win-partner" name="partner_id" required>
                                        <option value="">{{ __('crm::ui.opportunities.form.partner_choose') }}</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}" @selected((string) old('partner_id') === $customer->id)>{{ $customer->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('partner_id')
                                        <p class="field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('crm::ui.opportunities.show.win_submit') }}</button>
                            </div>
                        </form>
                    </section>

                    <section class="crm-panel" aria-labelledby="opportunity-lose-title">
                        <h2 id="opportunity-lose-title">{{ __('crm::ui.opportunities.show.lose_title') }}</h2>
                        <form class="crm-stack-form" method="post" action="{{ route('crm.opportunities.lose', ['opportunity' => $opportunity->id]) }}" onsubmit="return confirm('{{ __('crm::ui.opportunities.show.lose_confirm') }}')">
                            @csrf
                            <div class="form-field">
                                <label for="lose-reason">{{ __('crm::ui.opportunities.show.reason') }}</label>
                                <textarea id="lose-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-actions">
                                <button class="button crm-danger-button" type="submit">{{ __('crm::ui.opportunities.show.lose_submit') }}</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endif

            @include('crm::crm._activities', ['activityAction' => route('crm.opportunities.activities.store', ['opportunity' => $opportunity->id])])
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('crm.index') }}">← {{ __('crm::ui.opportunities.show.back') }}</a></p>
    </div>
@endsection
