<form class="settings-form crm-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('crm'))
        <p class="notice notice-error" role="alert">{{ $errors->first('crm') }}</p>
    @endif

    <div class="form-field">
        <label for="opportunity-title">{{ __('crm::ui.opportunities.form.title') }}</label>
        <input id="opportunity-title" name="title" type="text" maxlength="255" required value="{{ old('title', $opportunity->title ?? '') }}" placeholder="{{ __('crm::ui.opportunities.form.title_placeholder') }}" aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}">
        @error('title')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    @if ($lead)
        <input type="hidden" name="lead_id" value="{{ $lead->id }}">
        <p class="crm-subtitle"><span class="crm-muted">{{ __('crm::ui.opportunities.form.lead') }} :</span> <strong>{{ $lead->name }}</strong></p>
    @endif

    <div class="form-field">
        <label for="opportunity-partner">{{ __('crm::ui.opportunities.form.partner_id') }}</label>
        <select id="opportunity-partner" name="partner_id" aria-describedby="opportunity-partner-hint" aria-invalid="{{ $errors->has('partner_id') ? 'true' : 'false' }}">
            <option value="">{{ __('crm::ui.opportunities.form.partner_choose') }}</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected((string) old('partner_id', $opportunity->partner_id ?? ($lead->partner_id ?? '')) === $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </select>
        <p id="opportunity-partner-hint" class="field-hint">{{ __('crm::ui.opportunities.form.partner_hint') }}</p>
        @error('partner_id')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="crm-form-grid">
        @if ($opportunity === null)
            <div class="form-field">
                <label for="opportunity-stage">{{ __('crm::ui.opportunities.form.stage') }}</label>
                <select id="opportunity-stage" name="stage">
                    @foreach (\Afree\Crm\Domain\OpportunityStage::openStages() as $stage)
                        <option value="{{ $stage->value }}" @selected(old('stage', 'prospecting') === $stage->value)>{{ __('crm::ui.stage.'.$stage->value) }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="form-field">
            <label for="opportunity-probability">{{ __('crm::ui.opportunities.form.probability') }}</label>
            <input id="opportunity-probability" name="probability" type="number" min="0" max="100" step="1" value="{{ old('probability', $opportunity->probability ?? '') }}" aria-describedby="opportunity-probability-hint">
            <p id="opportunity-probability-hint" class="field-hint">{{ __('crm::ui.opportunities.form.probability_hint') }}</p>
            @error('probability')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="opportunity-amount">{{ __('crm::ui.opportunities.form.amount') }}</label>
            <input id="opportunity-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount', $opportunity ? $opportunity->money()->amount() : '') }}" aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}">
            @error('amount')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="opportunity-currency">{{ __('crm::ui.opportunities.form.currency') }}</label>
            <input id="opportunity-currency" type="text" value="{{ $defaultCurrency }}" readonly aria-describedby="opportunity-currency-hint">
            <p id="opportunity-currency-hint" class="field-hint">{{ __('crm::ui.opportunities.form.currency_hint') }}</p>
        </div>
        <div class="form-field">
            <label for="opportunity-close-date">{{ __('crm::ui.opportunities.form.expected_close_date') }}</label>
            <input id="opportunity-close-date" name="expected_close_date" type="date" value="{{ old('expected_close_date', $opportunity?->expected_close_date?->toDateString()) }}">
            @error('expected_close_date')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @include('crm::crm._owner_select', ['id' => 'opportunity-owner', 'name' => 'owner_user_id', 'label' => __('crm::ui.common.owner'), 'selected' => $opportunity->owner_user_id ?? ($lead->owner_user_id ?? null)])

    <div class="form-field">
        <label for="opportunity-notes">{{ __('crm::ui.opportunities.form.notes') }}</label>
        <textarea id="opportunity-notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $opportunity->notes ?? '') }}</textarea>
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ $cancelLabel }}</a>
    </div>
</form>
