@php($idPrefix = $idPrefix ?? 'contact')

<div class="partners-form-grid">
    <div class="form-field">
        <label for="{{ $idPrefix }}-first-name">{{ __('partners::ui.contacts.first_name') }}</label>
        <input id="{{ $idPrefix }}-first-name" name="first_name" type="text" maxlength="100" required value="{{ old('first_name', $contact->first_name ?? '') }}">
        @error('first_name')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-last-name">{{ __('partners::ui.contacts.last_name') }}</label>
        <input id="{{ $idPrefix }}-last-name" name="last_name" type="text" maxlength="100" required value="{{ old('last_name', $contact->last_name ?? '') }}">
        @error('last_name')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-job-title">{{ __('partners::ui.contacts.job_title') }}</label>
        <input id="{{ $idPrefix }}-job-title" name="job_title" type="text" maxlength="100" value="{{ old('job_title', $contact->job_title ?? '') }}">
        @error('job_title')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-email">{{ __('partners::ui.contacts.email') }}</label>
        <input id="{{ $idPrefix }}-email" name="email" type="email" maxlength="255" value="{{ old('email', $contact->email ?? '') }}">
        @error('email')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    <div class="form-field">
        <label for="{{ $idPrefix }}-phone">{{ __('partners::ui.contacts.phone') }}</label>
        <input id="{{ $idPrefix }}-phone" name="phone" type="text" maxlength="50" value="{{ old('phone', $contact->phone ?? '') }}">
        @error('phone')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>

<label class="partners-check">
    <input type="hidden" name="is_primary" value="0">
    <input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $contact->is_primary ?? false))>
    <span>{{ __('partners::ui.contacts.primary') }}</span>
</label>
