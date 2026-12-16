@extends('layouts.app')

@section('title', __('org::ui.teams.title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.teams'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-teams-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-teams-title">{{ __('org::ui.teams.heading') }}</h1>
                <p class="page-description">{{ __('org::ui.teams.description') }}</p>
                <div class="org-actions">
                    @if ($abilities['team_manage'])
                        <a class="button button-primary" href="{{ route('org.teams.create') }}">{{ __('org::ui.teams.new') }}</a>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="org-panel" aria-labelledby="org-teams-search-title">
                <h2 id="org-teams-search-title">{{ __('org::ui.teams.search_label') }}</h2>
                <form class="org-actions" method="get" action="{{ route('org.teams.index') }}">
                    <div class="form-field">
                        <label for="team-search">{{ __('org::ui.teams.search_label') }}</label>
                        <input id="team-search" name="q" type="search" maxlength="255" value="{{ $search }}" placeholder="{{ __('org::ui.teams.search_placeholder') }}">
                    </div>
                    <button class="button button-primary" type="submit">{{ __('org::ui.teams.apply') }}</button>
                    <a class="button" href="{{ route('org.teams.index') }}">{{ __('org::ui.teams.reset') }}</a>
                </form>
            </section>

            <section class="org-panel" aria-labelledby="org-teams-list-title">
                <h2 id="org-teams-list-title">{{ __('org::ui.teams.list_title') }}</h2>
                @if ($teams->isEmpty())
                    <div class="org-empty">
                        <strong>{{ __('org::ui.teams.empty') }}</strong>
                        <p>{{ __('org::ui.teams.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('org::ui.teams.code') }}</th>
                                    <th scope="col">{{ __('org::ui.teams.name') }}</th>
                                    <th scope="col">{{ __('org::ui.common.status') }}</th>
                                    <th scope="col">{{ __('org::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($teams as $team)
                                    <tr>
                                        <td>{{ $team->code }}</td>
                                        <td><a class="org-link" href="{{ route('org.teams.show', ['team' => $team->id]) }}">{{ $team->name }}</a></td>
                                        <td>
                                            <span class="org-badges">
                                                <span class="org-badge {{ $team->is_active ? 'org-badge-active' : 'org-badge-inactive' }}">{{ $team->is_active ? __('org::ui.common.active') : __('org::ui.common.inactive') }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="org-row-actions">
                                                <a class="org-link" href="{{ route('org.teams.show', ['team' => $team->id]) }}">{{ __('org::ui.teams.members') }}</a>
                                                @if ($abilities['team_manage'])
                                                    <a class="org-link" href="{{ route('org.teams.edit', ['team' => $team->id]) }}">{{ __('org::ui.common.edit') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </section>
    </div>
@endsection
