@extends('layouts.app')

@section('title', $lead->name.' | Afree-ERP')
@section('breadcrumb', __('crm::ui.leads.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}">
@endsection

@section('content')
    <div class="crm-page">
        <section class="page-section" aria-labelledby="lead-show-title">
            <header class="page-heading">
                <p class="crm-eyebrow">{{ __('crm::ui.leads.show.title') }}</p>
                <h1 id="lead-show-title">{{ $lead->name }}</h1>
                <p class="crm-subtitle">
                    <span class="crm-status crm-status-{{ $lead->status }}">{{ __('crm::ui.status.'.$lead->status) }}</span>
                    <span class="crm-badge">{{ __('crm::ui.source.'.$lead->source) }}</span>
                    @if ($lead->company_name)
                        <span class="crm-muted">{{ $lead->company_name }}</span>
                    @endif
                </p>
                <div class="crm-actions">
                    @if ($abilities['leads_update'] && $lead->isOpen())
                        <a class="button button-primary" href="{{ route('crm.leads.edit', ['lead' => $lead->id]) }}">{{ __('crm::ui.leads.show.edit') }}</a>
                    @endif
                    @if ($abilities['opportunities_create'] && $lead->status !== 'disqualified')
                        <a class="button" href="{{ route('crm.opportunities.create', ['lead' => $lead->id]) }}">{{ __('crm::ui.leads.show.new_opportunity') }}</a>
                    @endif
                    <a class="button" href="{{ route('crm.leads.index') }}">{{ __('crm::ui.leads.show.back') }}</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('crm'))
                <p class="notice notice-error" role="alert">{{ $errors->first('crm') }}</p>
            @endif
            @if (! $lead->isOpen())
                <p class="notice">{{ __('crm::ui.leads.show.closed_notice') }}</p>
            @endif

            <section class="crm-panel" aria-labelledby="lead-information-title">
                <h2 id="lead-information-title">{{ __('crm::ui.leads.show.information') }}</h2>
                <dl class="crm-details">
                    <div><dt>{{ __('crm::ui.common.owner') }}</dt><dd>{{ $users[$lead->owner_user_id]['name'] ?? __('crm::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('crm::ui.leads.form.email') }}</dt><dd>{{ $lead->email ?? __('crm::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('crm::ui.leads.form.phone') }}</dt><dd>{{ $lead->phone ?? __('crm::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('crm::ui.leads.form.notes') }}</dt><dd class="crm-prewrap">{{ $lead->notes ?? __('crm::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('crm::ui.leads.show.created_at') }}</dt><dd>{{ $lead->created_at->format('d/m/Y H:i') }}</dd></div>
                    @if ($lead->status === 'converted')
                        <div><dt>{{ __('crm::ui.leads.show.converted_to') }}</dt><dd>@include('crm::crm._partner', ['partnerId' => $lead->partner_id])</dd></div>
                        <div><dt>{{ __('crm::ui.leads.show.converted_at') }}</dt><dd>{{ $lead->converted_at?->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($lead->status === 'disqualified')
                        <div><dt>{{ __('crm::ui.leads.show.disqualified_reason') }}</dt><dd>{{ $lead->disqualified_reason }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($abilities['opportunities_read'])
                <section class="crm-panel" aria-labelledby="lead-opportunities-title">
                    <header class="crm-panel-heading">
                        <h2 id="lead-opportunities-title">{{ __('crm::ui.leads.show.opportunities') }}</h2>
                        <span class="crm-count">{{ trans_choice('crm::ui.opportunities.index.count', $opportunities->count(), ['count' => $opportunities->count()]) }}</span>
                    </header>
                    @if ($opportunities->isEmpty())
                        <p class="crm-empty-line">{{ __('crm::ui.leads.show.opportunities_empty') }}</p>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('crm::ui.opportunities.form.title') }}</th>
                                        <th scope="col">{{ __('crm::ui.opportunities.form.stage') }}</th>
                                        <th scope="col">{{ __('crm::ui.opportunities.form.amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($opportunities as $opportunity)
                                        <tr>
                                            <td><a class="crm-link" href="{{ route('crm.opportunities.show', ['opportunity' => $opportunity->id]) }}">{{ $opportunity->title }}</a></td>
                                            <td><span class="crm-stage crm-stage-{{ $opportunity->stage }}">{{ __('crm::ui.stage.'.$opportunity->stage) }}</span></td>
                                            <td>{{ \Afree\Crm\Http\Web\MoneyFormat::display($opportunity->money()->amount(), $opportunity->currency) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif

            @if ($abilities['leads_convert'] && $lead->isOpen())
                <div class="crm-split">
                    <section class="crm-panel" aria-labelledby="lead-convert-title">
                        <h2 id="lead-convert-title">{{ __('crm::ui.leads.show.convert_title') }}</h2>
                        <p class="field-hint">{{ __('crm::ui.leads.show.convert_hint') }}</p>
                        @if (\Illuminate\Support\Facades\Route::has('partners.create'))
                            <p><a class="crm-link" href="{{ route('partners.create') }}">{{ __('crm::ui.leads.show.create_partner') }}</a></p>
                        @endif
                        <form class="crm-stack-form" method="post" action="{{ route('crm.leads.convert', ['lead' => $lead->id]) }}">
                            @csrf
                            <div class="form-field">
                                <label for="convert-partner">{{ __('crm::ui.leads.show.partner_id') }}</label>
                                <select id="convert-partner" name="partner_id" required aria-invalid="{{ $errors->has('partner_id') ? 'true' : 'false' }}">
                                    <option value="">{{ __('crm::ui.leads.show.partner_choose') }}</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected((string) old('partner_id') === $customer->id)>{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                @error('partner_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <label class="crm-check">
                                <input type="hidden" name="create_opportunity" value="0">
                                <input type="checkbox" name="create_opportunity" value="1" @checked(old('create_opportunity'))>
                                <span>{{ __('crm::ui.leads.show.create_opportunity') }}</span>
                            </label>
                            <div class="crm-form-grid">
                                <div class="form-field">
                                    <label for="convert-title">{{ __('crm::ui.leads.show.opportunity_title') }}</label>
                                    <input id="convert-title" name="opportunity_title" type="text" maxlength="255" value="{{ old('opportunity_title') }}">
                                    @error('opportunity_title')
                                        <p class="field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="form-field">
                                    <label for="convert-amount">{{ __('crm::ui.leads.show.opportunity_amount') }}</label>
                                    <input id="convert-amount" name="opportunity_amount" type="text" inputmode="decimal" value="{{ old('opportunity_amount') }}">
                                    @error('opportunity_amount')
                                        <p class="field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('crm::ui.leads.show.convert_submit') }}</button>
                            </div>
                        </form>
                    </section>

                    <section class="crm-panel" aria-labelledby="lead-disqualify-title">
                        <h2 id="lead-disqualify-title">{{ __('crm::ui.leads.show.disqualify_title') }}</h2>
                        <p class="field-hint">{{ __('crm::ui.leads.show.disqualify_hint') }}</p>
                        <form class="crm-stack-form" method="post" action="{{ route('crm.leads.disqualify', ['lead' => $lead->id]) }}" onsubmit="return confirm('{{ __('crm::ui.leads.show.disqualify_confirm') }}')">
                            @csrf
                            <div class="form-field">
                                <label for="disqualify-reason">{{ __('crm::ui.leads.show.reason') }}</label>
                                <textarea id="disqualify-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-actions">
                                <button class="button crm-danger-button" type="submit">{{ __('crm::ui.leads.show.disqualify_submit') }}</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endif

            @include('crm::crm._activities', ['activityAction' => route('crm.leads.activities.store', ['lead' => $lead->id])])
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('crm.leads.index') }}">← {{ __('crm::ui.leads.show.back') }}</a></p>
    </div>
@endsection
