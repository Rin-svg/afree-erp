@extends('layouts.app')

@section('title', $employee->fullName().' | Afree-ERP')
@section('breadcrumb', __('hr::ui.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/hr.css') }}">
@endsection

@section('content')
    @php
        $displayDate = static fn (?string $value): string => $value === null || $value === '' ? '—' : substr($value, 0, 10);
        $display = static fn (mixed $value): string => $value === null || $value === '' ? '—' : (string) $value;
    @endphp
    <div class="hr-page">
        <section class="page-section" aria-labelledby="hr-employee-title">
            <header class="page-heading">
                <h1 id="hr-employee-title">{{ $employee->fullName() }}</h1>
                <p class="page-description">{{ $employee->matricule }} · {{ __('hr::ui.status.'.$employee->status) }}</p>
                <div class="hr-actions">
                    @if ($abilities['employee_update'] && $employee->isActive())
                        <a class="button button-primary" href="{{ route('hr.employees.edit', ['employee' => $employee->id]) }}">{{ __('hr::ui.show.edit') }}</a>
                    @endif
                    @if ($abilities['leave_request'] && $employee->isActive())
                        <a class="button" href="{{ route('hr.leave-requests.create', ['employee_id' => $employee->id]) }}">{{ __('hr::ui.show.new_leave') }}</a>
                    @endif
                    <a class="button" href="{{ route('hr.index') }}">{{ __('hr::ui.show.back') }}</a>
                </div>
            </header>

            @include('hr::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('hr'))
                <p class="notice notice-error" role="alert">{{ $errors->first('hr') }}</p>
            @endif

            <nav class="hr-tabs" role="tablist" aria-label="{{ __('hr::ui.show.tabs.overview') }}">
                @foreach ($tabs as $tabKey)
                    <a id="hr-tab-{{ $tabKey }}"
                       class="hr-tab{{ $activeTab === $tabKey ? ' active' : '' }}"
                       href="{{ route('hr.employees.show', ['employee' => $employee->id, 'tab' => $tabKey]) }}"
                       role="tab"
                       aria-controls="hr-panel-{{ $tabKey }}"
                       aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}">
                        {{ __('hr::ui.show.tabs.'.$tabKey) }}
                    </a>
                @endforeach
            </nav>

            <section id="hr-panel-overview" class="page-section hr-tab-panel" role="tabpanel" aria-labelledby="hr-tab-overview" @if ($activeTab !== 'overview') hidden @endif>
                <h2>{{ __('hr::ui.show.tabs.overview') }}</h2>

                <h3>{{ __('hr::ui.show.overview.identity') }}</h3>
                <dl class="hr-detail-grid">
                    <dt>{{ __('hr::ui.fields.first_name') }}</dt>
                    <dd>{{ $display($employee->first_name) }}</dd>
                    <dt>{{ __('hr::ui.fields.last_name') }}</dt>
                    <dd>{{ $display($employee->last_name) }}</dd>
                    <dt>{{ __('hr::ui.fields.birth_date') }}</dt>
                    <dd>{{ $displayDate($employee->birth_date) }}</dd>
                    <dt>{{ __('hr::ui.fields.birth_place') }}</dt>
                    <dd>{{ $display($employee->birth_place) }}</dd>
                    <dt>{{ __('hr::ui.fields.gender') }}</dt>
                    <dd>{{ $employee->gender ? __('hr::ui.gender.'.$employee->gender) : '—' }}</dd>
                    <dt>{{ __('hr::ui.fields.nationality') }}</dt>
                    <dd>{{ $display($employee->nationality) }}</dd>
                    <dt>{{ __('hr::ui.fields.email') }}</dt>
                    <dd>{{ $display($employee->email) }}</dd>
                    <dt>{{ __('hr::ui.fields.phone') }}</dt>
                    <dd>{{ $display($employee->phone) }}</dd>
                    <dt>{{ __('hr::ui.fields.address') }}</dt>
                    <dd>{{ $display($employee->address) }}</dd>
                    <dt>{{ __('hr::ui.fields.city') }}</dt>
                    <dd>{{ $display($employee->city) }}</dd>
                    <dt>{{ __('hr::ui.fields.country') }}</dt>
                    <dd>{{ $display($employee->country) }}</dd>
                </dl>

                <h3>{{ __('hr::ui.show.overview.employment') }}</h3>
                <dl class="hr-detail-grid">
                    <dt>{{ __('hr::ui.fields.job_title') }}</dt>
                    <dd>{{ $display($employee->job_title) }}</dd>
                    <dt>{{ __('hr::ui.fields.department') }}</dt>
                    <dd>
                        @if ($departmentName !== null || $employee->department !== null)
                            {{ $departmentName ?? $employee->department }}
                        @else
                            <span class="hr-muted">{{ __('hr::ui.show.overview.no_department') }}</span>
                        @endif
                    </dd>
                    <dt>{{ __('hr::ui.fields.hire_date') }}</dt>
                    <dd>{{ $displayDate($employee->hire_date) }}</dd>
                    <dt>{{ __('hr::ui.fields.contract_type') }}</dt>
                    <dd>{{ __('hr::ui.contract_type.'.$employee->contract_type) }}</dd>
                    <dt>{{ __('hr::ui.fields.status') }}</dt>
                    <dd>{{ __('hr::ui.status.'.$employee->status) }}</dd>
                    @if ($employee->termination_date !== null)
                        <dt>{{ __('hr::ui.fields.termination_date') }}</dt>
                        <dd>{{ $displayDate($employee->termination_date) }}</dd>
                        <dt>{{ __('hr::ui.fields.termination_reason') }}</dt>
                        <dd>{{ $display($employee->termination_reason) }}</dd>
                    @endif
                    <dt>{{ __('hr::ui.fields.user_account') }}</dt>
                    <dd>
                        @if ($account !== null)
                            {{ $account['name'] }} ({{ $account['email'] }})
                        @else
                            <span class="hr-muted">{{ __('hr::ui.fields.user_account_none') }}</span>
                        @endif
                    </dd>
                </dl>
            </section>

            <section id="hr-panel-health" class="page-section hr-tab-panel" role="tabpanel" aria-labelledby="hr-tab-health" @if ($activeTab !== 'health') hidden @endif>
                <h2>{{ __('hr::ui.show.health.title') }}</h2>
                <dl class="hr-detail-grid">
                    <dt>{{ __('hr::ui.fields.blood_group') }}</dt>
                    <dd>{{ $display($employee->blood_group) }}</dd>
                    <dt>{{ __('hr::ui.fields.allergies') }}</dt>
                    <dd>{{ $display($employee->allergies) }}</dd>
                    <dt>{{ __('hr::ui.fields.chronic_conditions') }}</dt>
                    <dd>{{ $display($employee->chronic_conditions) }}</dd>
                    <dt>{{ __('hr::ui.fields.disability') }}</dt>
                    <dd>{{ $display($employee->disability) }}</dd>
                    <dt>{{ __('hr::ui.fields.medical_notes') }}</dt>
                    <dd>{{ $display($employee->medical_notes) }}</dd>
                    <dt>{{ __('hr::ui.fields.health_insurance_number') }}</dt>
                    <dd>{{ $display($employee->health_insurance_number) }}</dd>
                    <dt>{{ __('hr::ui.fields.last_medical_checkup_date') }}</dt>
                    <dd>{{ $displayDate($employee->last_medical_checkup_date) }}</dd>
                    <dt>{{ __('hr::ui.fields.doctor_name') }}</dt>
                    <dd>{{ $display($employee->doctor_name) }}</dd>
                    <dt>{{ __('hr::ui.fields.doctor_phone') }}</dt>
                    <dd>{{ $display($employee->doctor_phone) }}</dd>
                </dl>

                <h3>{{ __('hr::ui.show.health.emergency') }}</h3>
                <dl class="hr-detail-grid">
                    <dt>{{ __('hr::ui.fields.emergency_contact_name') }}</dt>
                    <dd>{{ $display($employee->emergency_contact_name) }}</dd>
                    <dt>{{ __('hr::ui.fields.emergency_contact_phone') }}</dt>
                    <dd>{{ $display($employee->emergency_contact_phone) }}</dd>
                    <dt>{{ __('hr::ui.fields.emergency_contact_relation') }}</dt>
                    <dd>{{ $display($employee->emergency_contact_relation) }}</dd>
                </dl>
            </section>

            <section id="hr-panel-family" class="page-section hr-tab-panel" role="tabpanel" aria-labelledby="hr-tab-family" @if ($activeTab !== 'family') hidden @endif>
                <h2>{{ __('hr::ui.show.family.title') }}</h2>
                <dl class="hr-detail-grid">
                    <dt>{{ __('hr::ui.fields.marital_status') }}</dt>
                    <dd>{{ $employee->marital_status ? __('hr::ui.marital_status.'.$employee->marital_status) : __('hr::ui.show.family.none') }}</dd>
                    <dt>{{ __('hr::ui.fields.spouse_name') }}</dt>
                    <dd>{{ $display($employee->spouse_name) }}</dd>
                    <dt>{{ __('hr::ui.fields.spouse_phone') }}</dt>
                    <dd>{{ $display($employee->spouse_phone) }}</dd>
                    <dt>{{ __('hr::ui.show.family.children_count') }}</dt>
                    <dd>{{ $children->count() }}</dd>
                </dl>

                <h3>{{ __('hr::ui.show.family.children') }}</h3>
                @if ($children->isEmpty())
                    <p class="hr-muted">{{ __('hr::ui.show.family.no_children') }}</p>
                @else
                    <table class="hr-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hr::ui.fields.child_first_name') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.child_last_name') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.child_birth_date') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.child_gender') }}</th>
                                <th scope="col">{{ __('hr::ui.fields.child_notes') }}</th>
                                @if ($abilities['employee_update'] && $employee->isActive())
                                    <th scope="col">{{ __('hr::ui.common.actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($children as $child)
                                <tr>
                                    <td>{{ $child->first_name }}</td>
                                    <td>{{ $display($child->last_name) }}</td>
                                    <td>{{ $displayDate($child->birth_date) }}</td>
                                    <td>{{ $child->gender ? __('hr::ui.gender.'.$child->gender) : '—' }}</td>
                                    <td>{{ $display($child->notes) }}</td>
                                    @if ($abilities['employee_update'] && $employee->isActive())
                                        <td>
                                            <form class="hr-inline-form" method="post" action="{{ route('hr.employees.children.destroy', ['employee' => $employee->id, 'child' => $child->id]) }}" onsubmit="return confirm('{{ __('hr::ui.show.family.remove_confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="hr-inline-button" type="submit">{{ __('hr::ui.show.family.remove_child') }}</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($abilities['employee_update'] && $employee->isActive())
                    <h3>{{ __('hr::ui.show.family.add_child') }}</h3>
                    <form class="settings-form hr-form" method="post" action="{{ route('hr.employees.children.store', ['employee' => $employee->id]) }}">
                        @csrf
                        <div class="hr-form-grid">
                            <div class="form-field">
                                <label for="child-first-name">{{ __('hr::ui.fields.child_first_name') }}</label>
                                <input id="child-first-name" name="first_name" type="text" maxlength="120" required value="{{ old('first_name') }}" aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}">
                                @error('first_name')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="child-last-name">{{ __('hr::ui.fields.child_last_name') }}</label>
                                <input id="child-last-name" name="last_name" type="text" maxlength="120" value="{{ old('last_name') }}">
                                @error('last_name')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="child-birth-date">{{ __('hr::ui.fields.child_birth_date') }}</label>
                                <input id="child-birth-date" name="birth_date" type="date" value="{{ old('birth_date') }}">
                                @error('birth_date')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="child-gender">{{ __('hr::ui.fields.child_gender') }}</label>
                                <select id="child-gender" name="gender">
                                    <option value="">{{ __('hr::ui.common.none') }}</option>
                                    @foreach (\Afree\Hr\Domain\Gender::cases() as $gender)
                                        <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>{{ __('hr::ui.gender.'.$gender->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-field form-field-full">
                                <label for="child-notes">{{ __('hr::ui.fields.child_notes') }}</label>
                                <input id="child-notes" name="notes" type="text" maxlength="255" value="{{ old('notes') }}">
                                @error('notes')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('hr::ui.show.family.add_child') }}</button>
                        </div>
                    </form>
                @endif
            </section>

            <section id="hr-panel-account" class="page-section hr-tab-panel" role="tabpanel" aria-labelledby="hr-tab-account" @if ($activeTab !== 'account') hidden @endif>
                <h2>{{ __('hr::ui.show.account.title') }}</h2>
                @if ($account !== null)
                    <dl class="hr-detail-grid">
                        <dt>{{ __('hr::ui.show.account.linked') }}</dt>
                        <dd>{{ $account['name'] }}</dd>
                        <dt>{{ __('hr::ui.show.account.user_id') }}</dt>
                        <dd><code>{{ $account['id'] }}</code></dd>
                        <dt>{{ __('hr::ui.show.account.name') }}</dt>
                        <dd>{{ $account['name'] }}</dd>
                        <dt>{{ __('hr::ui.show.account.email') }}</dt>
                        <dd>{{ $account['email'] }}</dd>
                        <dt>{{ __('hr::ui.show.account.active') }}</dt>
                        <dd>{{ $account['is_active'] ? __('hr::ui.common.yes') : __('hr::ui.common.no') }}</dd>
                        <dt>{{ __('hr::ui.show.account.mfa') }}</dt>
                        <dd>{{ $account['mfa_enabled'] ? __('hr::ui.common.yes') : __('hr::ui.common.no') }}</dd>
                        <dt>{{ __('hr::ui.show.account.roles') }}</dt>
                        <dd>
                            @forelse ($account['roles'] as $role)
                                <span class="hr-badge">{{ $role['name'] }}@if ($role['is_administrator']) · admin @endif</span>
                            @empty
                                {{ __('hr::ui.show.account.no_roles') }}
                            @endforelse
                        </dd>
                        <dt>{{ __('hr::ui.show.account.last_login') }}</dt>
                        <dd>{{ $account['last_login_at'] !== null ? $account['last_login_at'] : __('hr::ui.show.account.never') }}</dd>
                        <dt>{{ __('hr::ui.show.account.locale') }}</dt>
                        <dd>{{ $display($account['locale']) }}</dd>
                        <dt>{{ __('hr::ui.show.account.created_at') }}</dt>
                        <dd>{{ $display($account['created_at']) }}</dd>
                        <dt>{{ __('hr::ui.show.account.photo') }}</dt>
                        <dd>{{ $account['has_profile_photo'] ? __('hr::ui.show.account.photo_yes') : __('hr::ui.show.account.photo_no') }}</dd>
                    </dl>
                    @if ($abilities['account_manage'] && \Illuminate\Support\Facades\Route::has('org.accounts.edit'))
                        <p><a class="button" href="{{ route('org.accounts.edit', ['user' => $account['id']]) }}">{{ __('hr::ui.show.account.open_accounts') }}</a></p>
                    @endif
                @else
                    <p>{{ __('hr::ui.show.account.none') }}</p>
                    @if ($abilities['employee_update'] && $employee->isActive())
                        <p class="hr-muted">{{ __('hr::ui.show.account.link_hint') }}</p>
                        <p><a class="button" href="{{ route('hr.employees.edit', ['employee' => $employee->id]) }}">{{ __('hr::ui.show.edit') }}</a></p>
                    @endif
                @endif
            </section>

            @if ($balances !== null)
                <section id="hr-panel-leaves" class="page-section hr-tab-panel" role="tabpanel" aria-labelledby="hr-tab-leaves" @if ($activeTab !== 'leaves') hidden @endif>
                    <h2>{{ __('hr::ui.show.balances') }}</h2>
                    <table class="hr-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hr::ui.show.leave_type') }}</th>
                                <th scope="col">{{ __('hr::ui.show.allowance') }}</th>
                                <th scope="col">{{ __('hr::ui.show.approved') }}</th>
                                <th scope="col">{{ __('hr::ui.show.pending') }}</th>
                                <th scope="col">{{ __('hr::ui.show.remaining') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($balances as $balance)
                                <tr>
                                    <td>{{ $balance['name'] }}</td>
                                    <td>{{ $balance['allowance'] ?? __('hr::ui.show.no_limit') }}</td>
                                    <td>{{ $balance['approved'] }}</td>
                                    <td>{{ $balance['pending'] }}</td>
                                    <td>{{ $balance['remaining'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <h3>{{ __('hr::ui.show.leaves') }}</h3>
                    @forelse ($leaves as $leave)
                        <p>{{ $leave->leaveType->name }} : {{ substr($leave->start_date, 0, 10) }} → {{ substr($leave->end_date, 0, 10) }} ({{ $leave->days }} {{ __('hr::ui.show.days') }}) — {{ __('hr::ui.leave_status.'.$leave->status) }}</p>
                    @empty
                        <p>{{ __('hr::ui.show.no_leaves') }}</p>
                    @endforelse
                </section>
            @endif

            @if ($summary !== null)
                <section id="hr-panel-attendance" class="page-section hr-tab-panel" role="tabpanel" aria-labelledby="hr-tab-attendance" @if ($activeTab !== 'attendance') hidden @endif>
                    <h2>{{ __('hr::ui.show.summary') }} ({{ $summary['month'] }})</h2>
                    <ul>
                        <li>{{ __('hr::ui.show.working_days') }} : {{ $summary['working_days'] }}</li>
                        <li>{{ __('hr::ui.show.present_days') }} : {{ $summary['present_days'] }}</li>
                        <li>{{ __('hr::ui.show.absent_days') }} : {{ $summary['absent_days'] }}</li>
                        <li>{{ __('hr::ui.show.leave_days') }} : {{ $summary['approved_leave_days'] }}</li>
                        <li>{{ __('hr::ui.show.unrecorded_days') }} : {{ $summary['unrecorded_days'] }}</li>
                        <li>{{ __('hr::ui.show.worked_hours') }} : {{ $summary['worked_hours'] }}</li>
                    </ul>
                </section>
            @endif
        </section>

        @if ($abilities['employee_terminate'] && $employee->isActive())
            <section class="page-section" aria-labelledby="hr-terminate-title">
                <h2 id="hr-terminate-title">{{ __('hr::ui.terminate.title') }}</h2>
                <p class="page-description">{{ __('hr::ui.terminate.description') }}</p>
                <form class="settings-form hr-form" method="post" action="{{ route('hr.employees.terminate', ['employee' => $employee->id]) }}" onsubmit="return confirm('{{ __('hr::ui.terminate.confirm') }}')">
                    @csrf
                    <div class="hr-form-grid">
                        <div class="form-field">
                            <label for="termination-date">{{ __('hr::ui.terminate.date') }}</label>
                            <input id="termination-date" name="termination_date" type="date" required value="{{ old('termination_date') }}" aria-invalid="{{ $errors->has('termination_date') ? 'true' : 'false' }}">
                            @error('termination_date')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="termination-reason">{{ __('hr::ui.terminate.reason') }}</label>
                            <input id="termination-reason" name="reason" type="text" maxlength="255" value="{{ old('reason') }}">
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit">{{ __('hr::ui.terminate.submit') }}</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
