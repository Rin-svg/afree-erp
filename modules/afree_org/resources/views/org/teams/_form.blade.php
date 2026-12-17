@php($editing = $team !== null)

<form class="org-panel" method="post" action="{{ $editing ? route('org.teams.update', ['team' => $team->id]) : route('org.teams.store') }}">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    @if ($errors->any())
        <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
    @endif

    <div class="org-form-grid">
        <div class="org-field">
            <label for="team-code">{{ __('org::ui.teams.code') }}</label>
            @if ($editing)
                <input id="team-code" type="text" value="{{ $team->code }}" disabled>
            @else
                <input id="team-code" name="code" type="text" maxlength="32" required pattern="[A-Za-z0-9_\-]+" value="{{ old('code') }}">
                <p class="org-field-hint">{{ __('org::ui.teams.code_hint') }}</p>
                @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            @endif
        </div>
        <div class="org-field">
            <label for="team-name">{{ __('org::ui.teams.name') }}</label>
            <input id="team-name" name="name" type="text" maxlength="120" required value="{{ old('name', $team?->name) }}">
            @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="team-department">{{ __('org::ui.teams.department') }}</label>
            <select id="team-department" name="department_id">
                <option value="">{{ __('org::ui.teams.no_department') }}</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) old('department_id', $team?->department_id) === $department->id)>{{ $department->code }} — {{ $department->name }}</option>
                @endforeach
            </select>
            @error('department_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="org-field">
            <label for="team-lead">{{ __('org::ui.teams.lead') }}</label>
            <select id="team-lead" name="lead_user_id">
                <option value="">{{ __('org::ui.teams.no_lead') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user['id'] }}" @selected((string) old('lead_user_id', $team?->lead_user_id) === $user['id'])>{{ $user['name'] }} ({{ $user['email'] }})</option>
                @endforeach
            </select>
            @error('lead_user_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($editing)
        <input type="hidden" name="is_active" value="0">
        <label class="org-check">
            <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $team?->is_active ?? true))>
            {{ __('org::ui.teams.active') }}
        </label>
    @endif

    <div class="form-actions">
        <button class="button button-primary" type="submit">{{ $editing ? __('org::ui.teams.edit_submit') : __('org::ui.teams.create_submit') }}</button>
        <a class="button" href="{{ route('org.teams.index') }}">{{ __('org::ui.common.cancel') }}</a>
    </div>
</form>
