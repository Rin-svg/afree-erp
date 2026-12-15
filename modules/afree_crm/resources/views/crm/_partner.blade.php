@if ($partnerId === null)
    <span class="crm-muted">{{ __('crm::ui.opportunities.show.no_customer') }}</span>
@elseif (isset($partners[$partnerId]))
    @if (\Illuminate\Support\Facades\Route::has('partners.show'))
        <a class="crm-link" href="{{ route('partners.show', ['partner' => $partnerId]) }}">{{ $partners[$partnerId]->name }}</a>
    @else
        {{ $partners[$partnerId]->name }}
    @endif
@else
    <span class="crm-muted">{{ __('crm::ui.common.unknown_partner') }}</span>
@endif
