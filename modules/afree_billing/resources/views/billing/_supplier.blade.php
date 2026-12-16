@if ($supplierId === null)
    <span class="billing-muted">{{ __('billing::ui.common.not_provided') }}</span>
@elseif (isset($partners[$supplierId]))
    @if (\Illuminate\Support\Facades\Route::has('partners.show'))
        <a class="billing-link" href="{{ route('partners.show', ['partner' => $supplierId]) }}">{{ $partners[$supplierId]->name }}</a>
    @else
        {{ $partners[$supplierId]->name }}
    @endif
@else
    <span class="billing-muted">{{ __('billing::ui.common.unknown_supplier') }}</span>
@endif
