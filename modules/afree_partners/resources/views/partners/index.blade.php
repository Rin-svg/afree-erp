@extends('layouts.app')

@section('title', __('partners::ui.index.title').' | Afree-ERP')
@section('breadcrumb', __('partners::ui.index.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/partners.css') }}">
@endsection

@section('content')
    <div class="partners-page">
        <section class="page-section" aria-labelledby="partners-page-title">
            <header class="page-heading">
                <p class="partners-eyebrow">{{ __('partners::ui.eyebrow') }}</p>
                <h1 id="partners-page-title">{{ __('partners::ui.index.heading') }}</h1>
                <p class="page-description">{{ __('partners::ui.index.description') }}</p>
                <div class="partners-actions">
                    @if ($abilities['create'])
                        <a class="button button-primary" href="{{ route('partners.create') }}">{{ __('partners::ui.index.new') }}</a>
                    @endif
                    @if ($abilities['import'])
                        <a class="button" href="{{ route('partners.import') }}">{{ __('partners::ui.index.import') }}</a>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif

            <section class="partners-panel" aria-labelledby="partners-filters-title">
                <h2 id="partners-filters-title">{{ __('partners::ui.index.filters_title') }}</h2>
                <form class="partners-filters" method="get" action="{{ route('partners.index') }}">
                    <div class="form-field">
                        <label for="filter-q">{{ __('partners::ui.index.search') }}</label>
                        <input id="filter-q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="255" placeholder="{{ __('partners::ui.index.search_placeholder') }}">
                    </div>
                    <div class="form-field">
                        <label for="filter-status">{{ __('partners::ui.index.status') }}</label>
                        <select id="filter-status" name="status">
                            <option value="">{{ __('partners::ui.index.all_statuses') }}</option>
                            @foreach (\Afree\Partners\Domain\PartnerStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('partners::ui.status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="partners-filter-checks">
                        <label class="partners-check">
                            <input type="checkbox" name="is_customer" value="1" @checked($filters['is_customer'])>
                            <span>{{ __('partners::ui.index.customer_only') }}</span>
                        </label>
                        <label class="partners-check">
                            <input type="checkbox" name="is_supplier" value="1" @checked($filters['is_supplier'])>
                            <span>{{ __('partners::ui.index.supplier_only') }}</span>
                        </label>
                    </div>
                    <div class="partners-filters-actions">
                        <button class="button button-primary" type="submit">{{ __('partners::ui.index.apply') }}</button>
                        <a class="button" href="{{ route('partners.index') }}">{{ __('partners::ui.index.reset') }}</a>
                    </div>
                </form>
            </section>

            <section class="partners-panel" aria-labelledby="partners-list-title">
                <header class="partners-panel-heading">
                    <h2 id="partners-list-title">{{ __('partners::ui.index.list_title') }}</h2>
                    <span class="partners-count">{{ trans_choice('partners::ui.index.count', $partners->total(), ['count' => $partners->total()]) }}</span>
                </header>

                @if ($partners->isEmpty())
                    <div class="partners-empty">
                        <strong>{{ __('partners::ui.index.empty') }}</strong>
                        <p>{{ __('partners::ui.index.empty_hint') }}</p>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('partners::ui.form.name') }}</th>
                                    <th scope="col">{{ __('partners::ui.form.roles') }}</th>
                                    <th scope="col">{{ __('partners::ui.form.email') }}</th>
                                    <th scope="col">{{ __('partners::ui.form.phone') }}</th>
                                    <th scope="col">{{ __('partners::ui.index.status') }}</th>
                                    <th scope="col">{{ __('partners::ui.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($partners as $partner)
                                    <tr>
                                        <td>
                                            <a class="partners-link" href="{{ route('partners.show', ['partner' => $partner->id]) }}">{{ $partner->name }}</a>
                                        </td>
                                        <td>
                                            <span class="partners-badges">
                                                @if ($partner->is_customer)
                                                    <span class="partners-badge">{{ __('partners::ui.form.customer') }}</span>
                                                @endif
                                                @if ($partner->is_supplier)
                                                    <span class="partners-badge">{{ __('partners::ui.form.supplier') }}</span>
                                                @endif
                                            </span>
                                        </td>
                                        <td>{{ $partner->email ?? '—' }}</td>
                                        <td>{{ $partner->phone ?? '—' }}</td>
                                        <td>
                                            <span class="partners-status partners-status-{{ $partner->status }}">{{ __('partners::ui.status.'.$partner->status) }}</span>
                                        </td>
                                        <td>
                                            <div class="partners-row-actions">
                                                <a class="partners-link" href="{{ route('partners.show', ['partner' => $partner->id]) }}">{{ __('partners::ui.common.view') }}</a>
                                                @if ($abilities['update'] && $partner->status === 'active')
                                                    <a class="partners-link" href="{{ route('partners.edit', ['partner' => $partner->id]) }}">{{ __('partners::ui.common.edit') }}</a>
                                                @endif
                                                @if ($abilities['archive'] && $partner->status === 'active')
                                                    <form class="partners-inline-form" method="post" action="{{ route('partners.archive', ['partner' => $partner->id]) }}" onsubmit="return confirm('{{ __('partners::ui.show.archive_confirm') }}')">
                                                        @csrf
                                                        <button class="partners-inline-button" type="submit">{{ __('partners::ui.common.archive') }}</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('partners::partners._pagination', ['paginator' => $partners])
                @endif
            </section>
        </section>
    </div>
@endsection
