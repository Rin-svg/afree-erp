@extends('layouts.app')

@section('title', __('org::ui.home.title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.organization'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-home-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-home-title">{{ __('org::ui.home.heading') }}</h1>
                <p class="page-description">{{ __('org::ui.home.description') }}</p>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <div class="org-cards">
                @if ($abilities['profile_manage'])
                    <section class="org-card" aria-labelledby="org-card-profile">
                        <h2 id="org-card-profile">{{ __('org::ui.home.profile_title') }}</h2>
                        <p>{{ __('org::ui.home.profile_text') }}</p>
                        <a class="org-link" href="{{ route('org.profile.edit') }}">{{ __('org::ui.home.open') }}</a>
                    </section>
                @endif
                @if ($abilities['site_read'])
                    <section class="org-card" aria-labelledby="org-card-sites">
                        <h2 id="org-card-sites">{{ __('org::ui.home.sites_title') }}</h2>
                        <p>{{ __('org::ui.home.sites_text') }}</p>
                        @if ($counts['sites'] !== null)
                            <span class="org-card-count">{{ $counts['sites'] }}</span>
                        @endif
                        <a class="org-link" href="{{ route('org.sites.index') }}">{{ __('org::ui.home.open') }}</a>
                    </section>
                @endif
                @if ($abilities['department_read'])
                    <section class="org-card" aria-labelledby="org-card-departments">
                        <h2 id="org-card-departments">{{ __('org::ui.home.departments_title') }}</h2>
                        <p>{{ __('org::ui.home.departments_text') }}</p>
                        @if ($counts['departments'] !== null)
                            <span class="org-card-count">{{ $counts['departments'] }}</span>
                        @endif
                        <a class="org-link" href="{{ route('org.departments.index') }}">{{ __('org::ui.home.open') }}</a>
                    </section>
                @endif
                @if ($abilities['team_read'])
                    <section class="org-card" aria-labelledby="org-card-teams">
                        <h2 id="org-card-teams">{{ __('org::ui.home.teams_title') }}</h2>
                        <p>{{ __('org::ui.home.teams_text') }}</p>
                        @if ($counts['teams'] !== null)
                            <span class="org-card-count">{{ $counts['teams'] }}</span>
                        @endif
                        <a class="org-link" href="{{ route('org.teams.index') }}">{{ __('org::ui.home.open') }}</a>
                    </section>
                @endif
                @if ($abilities['account_manage'])
                    <section class="org-card" aria-labelledby="org-card-accounts">
                        <h2 id="org-card-accounts">{{ __('org::ui.home.accounts_title') }}</h2>
                        <p>{{ __('org::ui.home.accounts_text') }}</p>
                        @if ($counts['accounts'] !== null)
                            <span class="org-card-count">{{ $counts['accounts'] }}</span>
                        @endif
                        <a class="org-link" href="{{ route('org.accounts.index') }}">{{ __('org::ui.home.open') }}</a>
                    </section>
                @endif
            </div>
        </section>
    </div>
@endsection
