@php($editing = $department !== null)

<form class="org-panel" method="post" action="{{ $editing ? route('org.departments.update', ['department' => $department->id]) : route('org.departments.store') }}">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    @if ($errors->any())
        <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
    @endif

    <div class="org-form-grid">
        <div class="org-field">
            <label for="department-code">{{ __('org::ui.departments.code') }}</label>
            @if ($editing)
                <input id="department-code" type="text" value="{{ $department->code }}" disabled>
            @else
                <input id="department-code" name="code" type="text" maxlength="32" required pattern="[A-Za-z0-9_\-]+" value="{{ old('code') }}">
                <p class="org-field-hint">{{ __('org::ui.departments.code_hint') }}</p>
                @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            @endif
        </div>
        <div class="org-field">
            <label for="department-name">{{ __('org::ui.departments.name') }}</label>
            <input id="department-name" name="name" type="text" maxlength="120" required value="{{ old('name', $department?->name) }}">
            @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="department-site">{{ __('org::ui.departments.site') }}</label>
            <select id="department-site" name="site_id">
                <option value="">{{ __('org::ui.departments.no_site') }}</option>
                @foreach ($sites as $site)
                    <option value="{{ $site->id }}" @selected((string) old('site_id', $department?->site_id) === $site->id)>{{ $site->code }} — {{ $site->name }}</option>
                @endforeach
            </select>
            @error('site_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="department-parent">{{ __('org::ui.departments.parent') }}</label>
            <select id="department-parent" name="parent_id">
                <option value="">{{ __('org::ui.departments.no_parent') }}</option>
                @foreach ($departments as $candidate)
                    <option value="{{ $candidate->id }}" @selected((string) old('parent_id', $department?->parent_id) === $candidate->id)>{{ $candidate->code }} — {{ $candidate->name }}</option>
                @endforeach
            </select>
            @error('parent_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($editing)
        <input type="hidden" name="is_active" value="0">
        <label class="org-check">
            <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $department?->is_active ?? true))>
            {{ __('org::ui.departments.active') }}
        </label>
    @endif

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $editing ? __('org::ui.departments.edit_submit') : __('org::ui.departments.create_submit') }}</button>
        <a class="button" href="{{ route('org.departments.index') }}">{{ __('org::ui.common.cancel') }}</a>
    </div>
</form>
