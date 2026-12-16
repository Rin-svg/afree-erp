<nav class="crm-tabs" aria-label="{{ __('crm::ui.nav.label') }}">
    @if ($abilities['opportunities_read'])
        <a class="crm-tab" href="{{ route('crm.index') }}" @if ($current === 'pipeline') aria-current="page" @endif>{{ __('crm::ui.nav.pipeline') }}</a>
    @endif
    @if ($abilities['leads_read'])
        <a class="crm-tab" href="{{ route('crm.leads.index') }}" @if ($current === 'leads') aria-current="page" @endif>{{ __('crm::ui.nav.leads') }}</a>
    @endif
    @if ($abilities['opportunities_read'])
        <a class="crm-tab" href="{{ route('crm.opportunities.index') }}" @if ($current === 'opportunities') aria-current="page" @endif>{{ __('crm::ui.nav.opportunities') }}</a>
    @endif
</nav>
