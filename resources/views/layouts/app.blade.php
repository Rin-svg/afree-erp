<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', config('app.name', 'Afree-ERP'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('afree-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600&amp;display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Caveat:700&amp;display=swap">
    @yield('head')
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
    <link rel="stylesheet" href="{{ asset('css/brand-mark.css') }}">
</head>
<body>
<div class="app-shell">
    <a class="skip-link" href="#main-content">{{ __('ui.common.skip_to_content') }}</a>
    <header class="app-header">
        <a class="brand" href="{{ route('dashboard') }}">
            <x-brand-mark />
            <span class="brand-name">Afree-ERP<small>{{ __('ui.brand.tagline') }}</small></span>
        </a>
        <nav class="primary-nav" aria-label="{{ __('ui.nav.main') }}">
            <a class="nav-link{{ request()->routeIs('dashboard') ? ' active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <span>{{ __('ui.nav.dashboard') }}</span>
            </a>
            <details class="nav-group" @if (request()->routeIs('account.*')) open @endif>
                <summary>{{ __('ui.nav.account') }}</summary>
                <div class="nav-dropdown">
                    <a href="{{ route('account.profile') }}" @if (request()->routeIs('account.profile*')) aria-current="page" @endif>{{ __('ui.nav.profile') }}</a>
                    <a href="{{ route('account.security') }}" @if (request()->routeIs('account.security*')) aria-current="page" @endif>{{ __('ui.nav.security') }}</a>
                    <a href="{{ route('account.api-tokens') }}" @if (request()->routeIs('account.api-tokens*')) aria-current="page" @endif>{{ __('ui.nav.tokens') }}</a>
                </div>
            </details>
            @if (count($navigation) > 0)
                <details class="nav-group">
                    <summary>{{ __('ui.nav.applications') }}</summary>
                    <div class="nav-dropdown">
                        @include('components.navigation-items', ['items' => $navigation])
                    </div>
                </details>
            @endif
            @if (auth()->user()->can('base.organization.manage') || auth()->user()->can('base.users.manage') || auth()->user()->can('base.roles.manage'))
                <details class="nav-group" @if (request()->routeIs('admin.*')) open @endif>
                    <summary>{{ __('ui.nav.administration') }}</summary>
                    <div class="nav-dropdown">
                        @can('base.organization.manage')
                            <a href="{{ route('admin.organization') }}" @if (request()->routeIs('admin.organization*')) aria-current="page" @endif>{{ __('ui.nav.organization') }}</a>
                        @endcan
                        @can('base.users.manage')
                            <a href="{{ route('admin.users') }}" @if (request()->routeIs('admin.users*')) aria-current="page" @endif>{{ __('ui.nav.users') }}</a>
                        @endcan
                        @can('base.roles.manage')
                            <a href="{{ route('admin.roles') }}" @if (request()->routeIs('admin.roles*')) aria-current="page" @endif>{{ __('ui.nav.roles') }}</a>
                        @endcan
                    </div>
                </details>
            @endif
        </nav>
        <div class="header-actions">
            @include('components.locale-switcher')
            <span class="environment"><span class="status-dot" aria-hidden="true"></span>{{ __('ui.nav.environment') }}</span>
            <div class="account-controls">
                <span class="user-avatar" aria-hidden="true">
                    @if (auth()->user()->profile_photo_path)
                        <img src="{{ route('account.profile.photo') }}" alt="">
                    @else
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}
                    @endif
                </span>
                <span class="account-name">{{ auth()->user()->name }}</span>
                <form class="logout-form" method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button" type="submit">{{ __('ui.nav.logout') }}</button>
                </form>
            </div>
        </div>
    </header>
    @hasSection('breadcrumb')
        <nav class="breadcrumbs" aria-label="{{ __('ui.breadcrumb.label') }}">
            <a href="{{ route('dashboard') }}">{{ __('ui.breadcrumb.home') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">@yield('breadcrumb')</span>
        </nav>
    @endif
    <main class="content{{ request()->routeIs('dashboard') ? ' content-dashboard' : '' }}" id="main-content" tabindex="-1">
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/layout.js') }}"></script>
</body>
</html>
