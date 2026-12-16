@extends('layouts.app')

@section('title', __('org::ui.accounts.title').' | Afree-ERP')
@section('breadcrumb', __('org::ui.nav.accounts'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/org.css') }}">
@endsection

@section('content')
    <div class="org-page">
        @include('org::org._nav')
        @php($roleNames = collect($roles)->pluck('name', 'id'))

        <section class="page-section" aria-labelledby="org-accounts-title">
            <header class="page-heading">
                <p class="org-eyebrow">{{ __('org::ui.eyebrow') }}</p>
                <h1 id="org-accounts-title">{{ __('org::ui.accounts.heading') }}</h1>
                <p class="page-description">{{ __('org::ui.accounts.description') }}</p>
                <div class="org-actions">
                    <a class="button button-primary" href="{{ route('org.accounts.create') }}">{{ __('org::ui.accounts.new') }}</a>
                    @can('base.roles.manage')
                        <a class="button" href="{{ route('admin.roles') }}">{{ __('org::ui.accounts.manage_roles') }}</a>
                    @endcan
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p class="notice notice-error" role="alert">{{ __('org::ui.common.errors') }}</p>
            @endif

            <section class="org-panel" aria-labelledby="org-accounts-list-title">
                <h2 id="org-accounts-list-title">{{ __('org::ui.accounts.list_title') }}</h2>
                @if (count($users) === 0)
                    <div class="org-empty">
                        <strong>{{ __('org::ui.accounts.empty') }}</strong>
                        <p>{{ __('org::ui.accounts.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('org::ui.accounts.name') }}</th>
                                    <th scope="col">{{ __('org::ui.accounts.email') }}</th>
                                    <th scope="col">{{ __('org::ui.accounts.roles') }}</th>
                                    <th scope="col">{{ __('org::ui.accounts.mfa') }}</th>
                                    <th scope="col">{{ __('org::ui.common.status') }}</th>
                                    <th scope="col">{{ __('org::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $account)
                                    <tr>
                                        <td>
                                            {{ $account['name'] }}
                                            @if ($account['id'] === auth()->id())
                                                <span class="org-badge">{{ __('org::ui.accounts.self') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $account['email'] }}</td>
                                        <td>
                                            <span class="org-badges">
                                                @forelse ($account['role_ids'] as $roleId)
                                                    <span class="org-badge">{{ $roleNames[$roleId] ?? $roleId }}</span>
                                                @empty
                                                    {{ __('org::ui.accounts.no_roles') }}
                                                @endforelse
                                            </span>
                                        </td>
                                        <td>{{ $account['mfa_enabled'] ? __('org::ui.accounts.mfa_enabled') : __('org::ui.accounts.mfa_disabled') }}</td>
                                        <td>
                                            <span class="org-badges">
                                                <span class="org-badge {{ $account['is_active'] ? 'org-badge-active' : 'org-badge-inactive' }}">{{ $account['is_active'] ? __('org::ui.common.active') : __('org::ui.common.inactive') }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="org-row-actions">
                                                <a class="org-link" href="{{ route('org.accounts.edit', ['user' => $account['id']]) }}">{{ __('org::ui.common.edit') }}</a>
                                                @if ($account['mfa_enabled'] && $account['id'] !== auth()->id())
                                                    <form class="org-inline-form" method="post" action="{{ route('org.accounts.mfa.reset', ['user' => $account['id']]) }}" onsubmit="return confirm('{{ __('org::ui.accounts.reset_mfa_confirm') }}')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="org-inline-button" type="submit">{{ __('org::ui.accounts.reset_mfa') }}</button>
                                                    </form>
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
