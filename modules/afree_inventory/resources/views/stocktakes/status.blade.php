@switch($status)
    @case(\Afree\Inventory\Domain\AdjustmentStatus::Validated)
        <span class="inv-badge is-confirmed">Validé</span>
        @break
    @case(\Afree\Inventory\Domain\AdjustmentStatus::Cancelled)
        <span class="inv-badge is-released">Annulé</span>
        @break
    @default
        <span class="inv-badge st-badge-draft">Brouillon</span>
@endswitch
