@extends('layouts.app')

@section('title', $partner->name.' | Afree-ERP')
@section('breadcrumb', __('partners::ui.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/partners.css') }}">
@endsection

@section('content')
    <div class="partners-page">
        <section class="page-section" aria-labelledby="partner-show-title">
            <header class="page-heading">
                <p class="partners-eyebrow">{{ __('partners::ui.eyebrow') }}</p>
                <h1 id="partner-show-title">{{ $partner->name }}</h1>
                <p class="partners-subtitle">
                    <span class="partners-status partners-status-{{ $partner->status }}">{{ __('partners::ui.status.'.$partner->status) }}</span>
                    @if ($partner->is_customer)
                        <span class="partners-badge">{{ __('partners::ui.form.customer') }}</span>
                    @endif
                    @if ($partner->is_supplier)
                        <span class="partners-badge">{{ __('partners::ui.form.supplier') }}</span>
                    @endif
                </p>
                <div class="partners-actions">
                    @if ($abilities['update'] && $partner->status === 'active')
                        <a class="button button-primary" href="{{ route('partners.edit', ['partner' => $partner->id]) }}">{{ __('partners::ui.show.edit') }}</a>
                    @endif
                    @if ($abilities['archive'] && $partner->status === 'active')
                        <form class="partners-inline-form" method="post" action="{{ route('partners.archive', ['partner' => $partner->id]) }}" onsubmit="return confirm('{{ __('partners::ui.show.archive_confirm') }}')">
                            @csrf
                            <button class="button partners-secondary-button" type="submit">{{ __('partners::ui.show.archive') }}</button>
                        </form>
                    @endif
                    <a class="button" href="{{ route('partners.index') }}">{{ __('partners::ui.show.back') }}</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('partner'))
                <p class="notice notice-error" role="alert">{{ $errors->first('partner') }}</p>
            @endif
            @if ($partner->status === 'archived')
                <p class="notice">{{ __('partners::ui.show.archived_notice') }}</p>
            @endif

            <section class="partners-panel" aria-labelledby="partner-information-title">
                <h2 id="partner-information-title">{{ __('partners::ui.show.information') }}</h2>
                <dl class="partners-details">
                    <div>
                        <dt>{{ __('partners::ui.form.email') }}</dt>
                        <dd>{{ $partner->email ?? __('partners::ui.common.not_provided_f') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('partners::ui.form.phone') }}</dt>
                        <dd>{{ $partner->phone ?? __('partners::ui.common.not_provided') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('partners::ui.form.tax_number') }}</dt>
                        <dd>{{ $partner->tax_number ?? __('partners::ui.common.not_provided') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('partners::ui.show.created_at') }}</dt>
                        <dd>{{ $partner->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('partners::ui.show.updated_at') }}</dt>
                        <dd>{{ $partner->updated_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </section>

            @if ($abilities['contacts_read'] || $abilities['contacts_manage'])
                <section class="partners-panel" aria-labelledby="partner-contacts-title">
                    <header class="partners-panel-heading">
                        <h2 id="partner-contacts-title">{{ __('partners::ui.contacts.section') }}</h2>
                        <span class="partners-count">{{ trans_choice('partners::ui.contacts.count', $contacts->count(), ['count' => $contacts->count()]) }}</span>
                    </header>

                    @if ($contacts->isEmpty())
                        <p class="partners-empty-line">{{ __('partners::ui.contacts.empty') }}</p>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('partners::ui.contacts.first_name') }} / {{ __('partners::ui.contacts.last_name') }}</th>
                                        <th scope="col">{{ __('partners::ui.contacts.job_title') }}</th>
                                        <th scope="col">{{ __('partners::ui.contacts.email') }}</th>
                                        <th scope="col">{{ __('partners::ui.contacts.phone') }}</th>
                                        <th scope="col">{{ __('partners::ui.common.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($contacts as $contact)
                                        <tr>
                                            <td>
                                                {{ $contact->first_name }} {{ $contact->last_name }}
                                                @if ($contact->is_primary)
                                                    <span class="partners-badge partners-badge-strong">{{ __('partners::ui.contacts.badge_primary') }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $contact->job_title ?? '—' }}</td>
                                            <td>{{ $contact->email ?? '—' }}</td>
                                            <td>{{ $contact->phone ?? '—' }}</td>
                                            <td>
                                                <div class="partners-row-actions">
                                                    @if ($abilities['contacts_manage'] && $partner->status === 'active')
                                                        <a class="partners-link" href="{{ route('partners.contacts.edit', ['partner' => $partner->id, 'contact' => $contact->id]) }}">{{ __('partners::ui.contacts.edit') }}</a>
                                                        <form class="partners-inline-form" method="post" action="{{ route('partners.contacts.destroy', ['partner' => $partner->id, 'contact' => $contact->id]) }}" onsubmit="return confirm('{{ __('partners::ui.contacts.delete_confirm') }}')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="partners-inline-button" type="submit">{{ __('partners::ui.contacts.delete') }}</button>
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

                    @if ($abilities['contacts_manage'] && $partner->status === 'active')
                        <h3>{{ __('partners::ui.contacts.add_title') }}</h3>
                        <form class="partners-inline-add" method="post" action="{{ route('partners.contacts.store', ['partner' => $partner->id]) }}">
                            @csrf
                            @include('partners::partners._contact-fields', ['contact' => null, 'idPrefix' => 'new-contact'])
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('partners::ui.contacts.add_submit') }}</button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif

            @if ($abilities['addresses_read'] || $abilities['addresses_manage'])
                <section class="partners-panel" aria-labelledby="partner-addresses-title">
                    <header class="partners-panel-heading">
                        <h2 id="partner-addresses-title">{{ __('partners::ui.addresses.section') }}</h2>
                        <span class="partners-count">{{ trans_choice('partners::ui.addresses.count', $addresses->count(), ['count' => $addresses->count()]) }}</span>
                    </header>

                    @if ($addresses->isEmpty())
                        <p class="partners-empty-line">{{ __('partners::ui.addresses.empty') }}</p>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('partners::ui.addresses.type') }}</th>
                                        <th scope="col">{{ __('partners::ui.addresses.line1') }}</th>
                                        <th scope="col">{{ __('partners::ui.common.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($addresses as $address)
                                        <tr>
                                            <td>
                                                {{ __('partners::ui.address_type.'.$address->type) }}
                                                @if ($address->is_default)
                                                    <span class="partners-badge partners-badge-strong">{{ __('partners::ui.addresses.badge_default') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $address->line1 }}<br>
                                                @if ($address->line2)
                                                    {{ $address->line2 }}<br>
                                                @endif
                                                {{ $address->postal_code ? $address->postal_code.' ' : '' }}{{ $address->city }}, {{ $address->country }}
                                            </td>
                                            <td>
                                                <div class="partners-row-actions">
                                                    @if ($abilities['addresses_manage'] && $partner->status === 'active')
                                                        <a class="partners-link" href="{{ route('partners.addresses.edit', ['partner' => $partner->id, 'address' => $address->id]) }}">{{ __('partners::ui.addresses.edit') }}</a>
                                                        <form class="partners-inline-form" method="post" action="{{ route('partners.addresses.destroy', ['partner' => $partner->id, 'address' => $address->id]) }}" onsubmit="return confirm('{{ __('partners::ui.addresses.delete_confirm') }}')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="partners-inline-button" type="submit">{{ __('partners::ui.addresses.delete') }}</button>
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

                    @if ($abilities['addresses_manage'] && $partner->status === 'active')
                        <h3>{{ __('partners::ui.addresses.add_title') }}</h3>
                        <form class="partners-inline-add" method="post" action="{{ route('partners.addresses.store', ['partner' => $partner->id]) }}">
                            @csrf
                            @include('partners::partners._address-fields', ['address' => null, 'idPrefix' => 'new-address'])
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('partners::ui.addresses.add_submit') }}</button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('partners.index') }}">← {{ __('partners::ui.show.back') }}</a></p>
    </div>
@endsection
