<form class="settings-form crm-form" method="post" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('crm'))
        <p class="notice notice-error" role="alert">{{ $errors->first('crm') }}</p>
    @endif

    <div class="crm-form-grid">
        <div class="form-field">
            <label for="lead-name">{{ __('crm::ui.leads.form.name') }}</label>
            <input id="lead-name" name="name" type="text" maxlength="255" required value="{{ old('name', $lead->name ?? '') }}" placeholder="{{ __('crm::ui.leads.form.name_placeholder') }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
            @error('name')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="lead-company">{{ __('crm::ui.leads.form.company_name') }}</label>
            <input id="lead-company" name="company_name" type="text" maxlength="255" value="{{ old('company_name', $lead->company_name ?? '') }}">
            @error('company_name')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="lead-email">{{ __('crm::ui.leads.form.email') }}</label>
            <input id="lead-email" name="email" type="email" maxlength="255" value="{{ old('email', $lead->email ?? '') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="lead-phone">{{ __('crm::ui.leads.form.phone') }}</label>
            <input id="lead-phone" name="phone" type="text" maxlength="50" value="{{ old('phone', $lead->phone ?? '') }}">
            @error('phone')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="form-field">
            <label for="lead-source">{{ __('crm::ui.leads.form.source') }}</label>
            <select id="lead-source" name="source">
                @foreach (\Afree\Crm\Domain\LeadSource::cases() as $source)
                    <option value="{{ $source->value }}" @selected(old('source', $lead->source ?? 'other') === $source->value)>{{ __('crm::ui.source.'.$source->value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-field">
            <label for="lead-status">{{ __('crm::ui.leads.form.status') }}</label>
            <select id="lead-status" name="status">
                @foreach (\Afree\Crm\Domain\LeadStatus::openValues() as $status)
                    <option value="{{ $status }}" @selected(old('status', $lead->status ?? 'new') === $status)>{{ __('crm::ui.status.'.$status) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @include('crm::crm._owner_select', ['id' => 'lead-owner', 'name' => 'owner_user_id', 'label' => __('crm::ui.common.owner'), 'selected' => $lead->owner_user_id ?? null])

    <div class="form-field">
        <label for="lead-notes">{{ __('crm::ui.leads.form.notes') }}</label>
        <textarea id="lead-notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $lead->notes ?? '') }}</textarea>
        @error('notes')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
        <a class="button" href="{{ $cancelUrl }}">{{ $cancelLabel }}</a>
    </div>
</form>
