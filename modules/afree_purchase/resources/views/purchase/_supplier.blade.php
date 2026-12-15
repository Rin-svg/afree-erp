@if ($supplierId === null)
    <span class="purchase-muted">{{ __('purchase::ui.common.not_provided') }}</span>
@elseif (isset($partners[$supplierId]))
    @if (\Illuminate\Support\Facades\Route::has('partners.show'))
        <a class="purchase-link" href="{{ route('partners.show', ['partner' => $supplierId]) }}">{{ $partners[$supplierId]->name }}</a>
    @else
        {{ $partners[$supplierId]->name }}
    @endif
@else
    <span class="purchase-muted">{{ __('purchase::ui.common.unknown_supplier') }}</span>
@endif
