@php
    $editing = $intervention !== null;
    $selectedPartner = old('partner_id', $intervention?->partner_id);
    $scheduledAt = old('scheduled_at', $intervention?->scheduled_at?->format('Y-m-d\TH:i'));
@endphp

<section class="service-panel" aria-labelledby="service-form-title">
    <h2 id="service-form-title">{{ $editing ? __('service::ui.form.edit_title') : __('service::ui.form.create_title') }}</h2>
    <p class="service-help">{{ __('service::ui.form.description') }}</p>
    @if (! $editing)
        <form method="get" action="{{ route('service.interventions.create') }}" class="service-actions">
            <div class="service-field">
                <label for="partner-q">{{ __('service::ui.form.search_customers') }}</label>
                <input id="partner-q" type="search" name="partner_q" value="{{ $partnerSearch }}" maxlength="160">
                <p class="service-help">{{ __('service::ui.form.search_customers_hint') }}</p>
            </div>
            <button class="button" type="submit">{{ __('service::ui.form.search') }}</button>
        </form>
    @endif

    <form method="post" action="{{ $editing ? route('service.interventions.update', ['intervention' => $intervention->id]) : route('service.interventions.store') }}">
        @csrf
        @if ($editing)
            @method('patch')
        @endif
        <div class="service-form-grid">
            <div class="service-field service-span-two">
                <label for="partner-id">{{ __('service::ui.form.customer') }} <span aria-hidden="true">*</span></label>
                <select id="partner-id" name="partner_id" required>
                    <option value="">{{ __('service::ui.form.choose_customer') }}</option>
                    @foreach ($partners as $partner)
                        <option value="{{ $partner->id }}" @selected($selectedPartner === $partner->id)>{{ $partner->name }}</option>
                    @endforeach
                </select>
                @error('partner_id')<p class="service-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="service-field service-span-two">
                <label for="intervention-title">{{ __('service::ui.form.title') }} <span aria-hidden="true">*</span></label>
                <input id="intervention-title" name="title" type="text" value="{{ old('title', $intervention?->title) }}" maxlength="160" required>
                @error('title')<p class="service-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="service-field service-span-two">
                <label for="intervention-description">{{ __('service::ui.form.details') }}</label>
                <textarea id="intervention-description" name="description" maxlength="5000">{{ old('description', $intervention?->description) }}</textarea>
                @error('description')<p class="service-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="service-field">
                <label for="scheduled-at">{{ __('service::ui.form.scheduled_at') }}</label>
                <input id="scheduled-at" name="scheduled_at" type="datetime-local" value="{{ $scheduledAt }}">
                @error('scheduled_at')<p class="service-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="service-field">
                <label for="technician-id">{{ __('service::ui.form.technician') }}</label>
                <select id="technician-id" name="technician_id">
                    <option value="">{{ __('service::ui.form.no_technician') }}</option>
                    @foreach ($technicians as $technician)
                        <option value="{{ $technician->id }}" @selected(old('technician_id', $intervention?->technician_id) === $technician->id)>{{ $technician->name }}</option>
                    @endforeach
                </select>
                @error('technician_id')<p class="service-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="service-actions">
            <button class="button button-primary" type="submit">{{ $editing ? __('service::ui.form.update') : __('service::ui.form.save') }}</button>
            <a class="button" href="{{ $editing ? route('service.interventions.show', ['intervention' => $intervention->id]) : route('service.interventions.index') }}">{{ __('service::ui.common.cancel') }}</a>
        </div>
    </form>
</section>
