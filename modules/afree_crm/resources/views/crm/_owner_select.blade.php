<div class="form-field">
    <label for="{{ $id }}">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}">
        @foreach ($users as $user)
            <option value="{{ $user['id'] }}" @selected(old($name, $selected ?? $currentUserId) === $user['id'])>{{ $user['name'] }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="field-error" role="alert">{{ $message }}</p>
    @enderror
</div>
