@extends('layouts.app')

@section('title', __('org::ui.sites.title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.sites'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')

        <section class="page-section" aria-labelledby="org-sites-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-sites-title">{{ __('org::ui.sites.heading') }}</h1>
                <p class="page-description">{{ __('org::ui.sites.description') }}</p>
                <div class="org-actions">
                    @if ($abilities['site_manage'])
                        <a class="button button-primary" href="{{ route('org.sites.create') }}">{{ __('org::ui.sites.new') }}</a>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="org-panel" aria-labelledby="org-sites-search-title">
                <h2 id="org-sites-search-title">{{ __('org::ui.sites.search_label') }}</h2>
                <form class="org-actions" method="get" action="{{ route('org.sites.index') }}">
                    <div class="form-field">
                        <label for="site-search">{{ __('org::ui.sites.search_label') }}</label>
                        <input id="site-search" name="q" type="search" maxlength="255" value="{{ $search }}" placeholder="{{ __('org::ui.sites.search_placeholder') }}">
                    </div>
                    <button class="button button-primary" type="submit">{{ __('org::ui.sites.apply') }}</button>
                    <a class="button" href="{{ route('org.sites.index') }}">{{ __('org::ui.sites.reset') }}</a>
                </form>
            </section>

            <section class="org-panel" aria-labelledby="org-sites-list-title">
                <h2 id="org-sites-list-title">{{ __('org::ui.sites.list_title') }}</h2>
                @if ($sites->isEmpty())
                    <div class="org-empty">
                        <strong>{{ __('org::ui.sites.empty') }}</strong>
                        <p>{{ __('org::ui.sites.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('org::ui.sites.code') }}</th>
                                    <th scope="col">{{ __('org::ui.sites.name') }}</th>
                                    <th scope="col">{{ __('org::ui.sites.city') }}</th>
                                    <th scope="col">{{ __('org::ui.sites.headquarters') }}</th>
                                    <th scope="col">{{ __('org::ui.common.status') }}</th>
                                    <th scope="col">{{ __('org::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sites as $site)
                                    <tr>
                                        <td>{{ $site->code }}</td>
                                        <td>{{ $site->name }}</td>
                                        <td>{{ $site->city ?? __('org::ui.common.not_provided_f') }}</td>
                                        <td>{{ $site->is_headquarters ? __('org::ui.sites.headquarters_yes') : __('org::ui.sites.headquarters_no') }}</td>
                                        <td>
                                            <span class="org-badges">
                                                <span class="org-badge {{ $site->is_active ? 'org-badge-active' : 'org-badge-inactive' }}">{{ $site->is_active ? __('org::ui.common.active') : __('org::ui.common.inactive') }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            @if ($abilities['site_manage'])
                                                <a class="org-link" href="{{ route('org.sites.edit', ['site' => $site->id]) }}">{{ __('org::ui.common.edit') }}</a>
                                            @endif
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
