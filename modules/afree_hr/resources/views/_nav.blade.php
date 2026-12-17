<nav class="hr-nav" aria-label="{{ __('hr::ui.title') }}">
    @if ($abilities['employee_read'])
        <a class="hr-nav-link{{ request()->routeIs('hr.index', 'hr.employees.*') ? ' active' : '' }}" href="{{ route('hr.index') }}">{{ __('hr::ui.nav.employees') }}</a>
    @endif
    @if ($abilities['leave_read'])
        <a class="hr-nav-link{{ request()->routeIs('hr.leave-requests.*') ? ' active' : '' }}" href="{{ route('hr.leave-requests.index') }}">{{ __('hr::ui.nav.leaves') }}</a>
        <a class="hr-nav-link{{ request()->routeIs('hr.leave-types.*') ? ' active' : '' }}" href="{{ route('hr.leave-types.index') }}">{{ __('hr::ui.nav.leave_types') }}</a>
    @endif
    @if ($abilities['attendance_read'])
        <a class="hr-nav-link{{ request()->routeIs('hr.attendances.*') ? ' active' : '' }}" href="{{ route('hr.attendances.index') }}">{{ __('hr::ui.nav.attendances') }}</a>
    @endif
</nav>
