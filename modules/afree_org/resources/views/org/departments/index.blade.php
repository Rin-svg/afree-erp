@extends('layouts.app')

@section('title', __('org::ui.departments.title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.departments'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')
        @php($siteNames = $sites->keyBy('id'))

        <section class="page-section" aria-labelledby="org-departments-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-departments-title">{{ __('org::ui.departments.heading') }}</h1>
                <p class="page-description">{{ __('org::ui.departments.description') }}</p>
                <div class="org-actions">
                    @if ($abilities['department_manage'])
                        <a class="button button-primary" href="{{ route('org.departments.create') }}">{{ __('org::ui.departments.new') }}</a>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="org-panel" aria-labelledby="org-departments-search-title">
                <h2 id="org-departments-search-title">{{ __('org::ui.departments.search_label') }}</h2>
                <form class="org-actions" method="get" action="{{ route('org.departments.index') }}">
                    <div class="form-field">
                        <label for="department-search">{{ __('org::ui.departments.search_label') }}</label>
                        <input id="department-search" name="q" type="search" maxlength="255" value="{{ $search }}" placeholder="{{ __('org::ui.departments.search_placeholder') }}">
                    </div>
                    <button class="button button-primary" type="submit">{{ __('org::ui.departments.apply') }}</button>
                    <a class="button" href="{{ route('org.departments.index') }}">{{ __('org::ui.departments.reset') }}</a>
                </form>
            </section>

            <section class="org-panel" aria-labelledby="org-departments-list-title">
                <h2 id="org-departments-list-title">{{ __('org::ui.departments.list_title') }}</h2>
                @if ($departments->isEmpty())
                    <div class="org-empty">
                        <strong>{{ __('org::ui.departments.empty') }}</strong>
                        <p>{{ __('org::ui.departments.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('org::ui.departments.code') }}</th>
                                    <th scope="col">{{ __('org::ui.departments.name') }}</th>
                                    <th scope="col">{{ __('org::ui.departments.site') }}</th>
                                    <th scope="col">{{ __('org::ui.common.status') }}</th>
                                    <th scope="col">{{ __('org::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($departments as $department)
                                    <tr>
                                        <td>{{ $department->code }}</td>
                                        <td>{{ $department->name }}</td>
                                        <td>
                                            @if ($department->site_id !== null)
                                                {{ $siteNames->get($department->site_id)?->name ?? __('org::ui.common.not_provided_f') }}
                                            @else
                                                {{ __('org::ui.departments.no_site') }}
                                            @endif
                                        </td>
                                        <td>
                                            <span class="org-badges">
                                                <span class="org-badge {{ $department->is_active ? 'org-badge-active' : 'org-badge-inactive' }}">{{ $department->is_active ? __('org::ui.common.active') : __('org::ui.common.inactive') }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            @if ($abilities['department_manage'])
                                                <a class="org-link" href="{{ route('org.departments.edit', ['department' => $department->id]) }}">{{ __('org::ui.common.edit') }}</a>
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
