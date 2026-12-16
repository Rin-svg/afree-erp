<nav class="org-nav" aria-label="{{ __('org::ui.nav.label') }}">
    <a class="org-tab" href="{{ route('org.index') }}" @if (request()->routeIs('org.index')) aria-current="page" @endif>{{ __('org::ui.nav.organization') }}</a>
    @if ($abilities['profile_manage'])
        <a class="org-tab" href="{{ route('org.profile.edit') }}" @if (request()->routeIs('org.profile.*')) aria-current="page" @endif>{{ __('org::ui.nav.profile') }}</a>
    @endif
    @if ($abilities['site_read'])
        <a class="org-tab" href="{{ route('org.sites.index') }}" @if (request()->routeIs('org.sites.*')) aria-current="page" @endif>{{ __('org::ui.nav.sites') }}</a>
    @endif
    @if ($abilities['department_read'])
        <a class="org-tab" href="{{ route('org.departments.index') }}" @if (request()->routeIs('org.departments.*')) aria-current="page" @endif>{{ __('org::ui.nav.departments') }}</a>
    @endif
    @if ($abilities['team_read'])
        <a class="org-tab" href="{{ route('org.teams.index') }}" @if (request()->routeIs('org.teams.*')) aria-current="page" @endif>{{ __('org::ui.nav.teams') }}</a>
    @endif
    @if ($abilities['account_manage'])
        <a class="org-tab" href="{{ route('org.accounts.index') }}" @if (request()->routeIs('org.accounts.*')) aria-current="page" @endif>{{ __('org::ui.nav.accounts') }}</a>
    @endif
</nav>
