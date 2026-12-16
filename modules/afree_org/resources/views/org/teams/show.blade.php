@extends('layouts.app')

@section('title', $team->name.' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.teams'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')
        @php($memberUserIds = collect($members)->pluck('user_id')->all())
        @php($availableUsers = collect($users)->reject(static fn (array $user): bool => in_array($user['id'], $memberUserIds, true))->values())

        <section class="page-section" aria-labelledby="org-team-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-team-title">{{ $team->name }}</h1>
                <div class="org-actions">
                    @if ($abilities['team_manage'])
                        <a class="button button-primary" href="{{ route('org.teams.edit', ['team' => $team->id]) }}">{{ __('org::ui.common.edit') }}</a>
                    @endif
                    <a class="button" href="{{ route('org.teams.index') }}">{{ __('org::ui.teams.back') }}</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
            @endif

            <section class="org-panel" aria-labelledby="org-team-details-title">
                <h2 id="org-team-details-title">{{ __('org::ui.teams.details') }}</h2>
                <dl class="org-details">
                    <div>
                        <dt>{{ __('org::ui.teams.code') }}</dt>
                        <dd>{{ $team->code }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('org::ui.teams.name') }}</dt>
                        <dd>{{ $team->name }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('org::ui.teams.lead') }}</dt>
                        <dd>
                            @if ($team->lead_user_id !== null)
                                {{ $userNames[$team->lead_user_id] ?? __('org::ui.common.not_provided') }}
                            @else
                                {{ __('org::ui.teams.no_lead') }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>{{ __('org::ui.common.status') }}</dt>
                        <dd>{{ $team->is_active ? __('org::ui.common.active') : __('org::ui.common.inactive') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="org-panel" aria-labelledby="org-team-members-title">
                <h2 id="org-team-members-title">{{ __('org::ui.teams.members') }}</h2>
                @if ($members->isEmpty())
                    <div class="org-empty">
                        <strong>{{ __('org::ui.teams.no_members') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('org::ui.teams.member_user') }}</th>
                                    <th scope="col">{{ __('org::ui.teams.member_role') }}</th>
                                    @if ($abilities['team_manage'])
                                        <th scope="col">{{ __('org::ui.common.actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($members as $member)
                                    <tr>
                                        <td>{{ $userNames[$member->user_id] ?? __('org::ui.common.not_provided') }}</td>
                                        <td>
                                            <span class="org-badge">{{ $member->role === 'lead' ? __('org::ui.teams.role_lead') : __('org::ui.teams.role_member') }}</span>
                                        </td>
                                        @if ($abilities['team_manage'])
                                            <td>
                                                <form class="org-inline-form" method="post" action="{{ route('org.teams.members.destroy', ['team' => $team->id, 'member' => $member->id]) }}" onsubmit="return confirm('{{ __('org::ui.teams.remove_confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="org-inline-button" type="submit">{{ __('org::ui.teams.remove_member') }}</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($abilities['team_manage'] && $availableUsers->isNotEmpty())
                    <form class="org-panel" method="post" action="{{ route('org.teams.members.store', ['team' => $team->id]) }}">
                        @csrf
                        <h3>{{ __('org::ui.teams.add_member') }}</h3>
                        <div class="org-form-grid">
                            <div class="org-field">
                                <label for="team-member-user">{{ __('org::ui.teams.member_user') }}</label>
                                <select id="team-member-user" name="user_id" required>
                                    @foreach ($availableUsers as $user)
                                        <option value="{{ $user['id'] }}" @selected(old('user_id') === $user['id'])>{{ $user['name'] }} ({{ $user['email'] }})</option>
                                    @endforeach
                                </select>
                                @error('user_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="org-field">
                                <label for="team-member-role">{{ __('org::ui.teams.member_role') }}</label>
                                <select id="team-member-role" name="role">
                                    <option value="member" @selected(old('role', 'member') === 'member')>{{ __('org::ui.teams.role_member') }}</option>
                                    <option value="lead" @selected(old('role') === 'lead')>{{ __('org::ui.teams.role_lead') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('org::ui.teams.add_submit') }}</button>
                        </div>
                    </form>
                @endif
            </section>
        </section>
    </div>
@endsection
