@if ($abilities['activities_read'] || $abilities['activities_manage'])
    <section class="crm-panel" aria-labelledby="crm-activities-title">
        <header class="crm-panel-heading">
            <h2 id="crm-activities-title">{{ __('crm::ui.activities.section') }}</h2>
            <span class="crm-count">{{ trans_choice('crm::ui.activities.count', $activities->count(), ['count' => $activities->count()]) }}</span>
        </header>

        @if ($activities->isEmpty())
            <p class="crm-empty-line">{{ __('crm::ui.activities.empty') }}</p>
        @else
            <ol class="crm-timeline">
                @foreach ($activities as $activity)
                    <li class="crm-timeline-item @if ($activity->completed_at) crm-timeline-done @endif">
                        <span class="crm-activity-type crm-activity-{{ $activity->type }}">{{ __('crm::ui.activity_type.'.$activity->type) }}</span>
                        <div class="crm-timeline-body">
                            <strong>{{ $activity->subject }}</strong>
                            @if ($activity->description)
                                <p>{{ $activity->description }}</p>
                            @endif
                            <p class="crm-timeline-meta">
                                @if (isset($users[$activity->assigned_user_id]))
                                    <span class="crm-badge">{{ __('crm::ui.activities.assigned_to', ['name' => $users[$activity->assigned_user_id]['name']]) }}</span>
                                @endif
                                @if ($activity->completed_at)
                                    {{ __('crm::ui.activities.done_on', ['date' => $activity->completed_at->format('d/m/Y H:i')]) }}
                                @elseif ($activity->due_at)
                                    {{ __('crm::ui.activities.due_on', ['date' => $activity->due_at->format('d/m/Y H:i')]) }}
                                    @if ($activity->isOverdue())
                                        <span class="crm-badge crm-badge-danger">{{ __('crm::ui.activities.overdue') }}</span>
                                    @endif
                                @else
                                    <span class="crm-badge">{{ __('crm::ui.activities.pending') }}</span>
                                @endif
                            </p>
                        </div>
                        @if ($abilities['activities_manage'])
                            <div class="crm-row-actions">
                                @if (! $activity->completed_at)
                                    <form class="crm-inline-form" method="post" action="{{ route('crm.activities.complete', ['activity' => $activity->id]) }}">
                                        @csrf
                                        <button class="crm-inline-button" type="submit">{{ __('crm::ui.activities.complete') }}</button>
                                    </form>
                                @endif
                                <form class="crm-inline-form" method="post" action="{{ route('crm.activities.destroy', ['activity' => $activity->id]) }}" onsubmit="return confirm('{{ __('crm::ui.activities.delete_confirm') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="crm-inline-button crm-danger" type="submit">{{ __('crm::ui.activities.delete') }}</button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($abilities['activities_manage'])
            <h3>{{ __('crm::ui.activities.add_title') }}</h3>
            <form class="crm-inline-add" method="post" action="{{ $activityAction }}">
                @csrf
                <div class="crm-form-grid">
                    <div class="form-field">
                        <label for="activity-type">{{ __('crm::ui.activities.type') }}</label>
                        <select id="activity-type" name="type" required>
                            @foreach (\Afree\Crm\Domain\ActivityType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('type', 'call') === $type->value)>{{ __('crm::ui.activity_type.'.$type->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    @include('crm::crm._owner_select', ['id' => 'activity-assignee', 'name' => 'assigned_user_id', 'label' => __('crm::ui.activities.assignee'), 'selected' => null])
                    <div class="form-field">
                        <label for="activity-due-at">{{ __('crm::ui.activities.due_at') }}</label>
                        <input id="activity-due-at" name="due_at" type="datetime-local" value="{{ old('due_at') }}">
                        @error('due_at')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="form-field">
                    <label for="activity-subject">{{ __('crm::ui.activities.subject') }}</label>
                    <input id="activity-subject" name="subject" type="text" maxlength="255" required value="{{ old('subject') }}" aria-invalid="{{ $errors->has('subject') ? 'true' : 'false' }}">
                    @error('subject')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="form-field">
                    <label for="activity-description">{{ __('crm::ui.activities.description') }}</label>
                    <textarea id="activity-description" name="description" rows="3" maxlength="5000">{{ old('description') }}</textarea>
                </div>
                <label class="crm-check">
                    <input type="hidden" name="completed" value="0">
                    <input type="checkbox" name="completed" value="1" @checked(old('completed'))>
                    <span>{{ __('crm::ui.activities.completed') }}</span>
                </label>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('crm::ui.activities.add_submit') }}</button>
                </div>
            </form>
        @endif
    </section>
@endif
