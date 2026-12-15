<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Purchase order of a supplier. Internal to afree_purchase: other modules use
 * the public PurchaseOrderDirectory contract instead.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $number
 * @property string $supplier_id
 * @property string $status
 * @property string $currency
 * @property string $total numeric(14,2) as a decimal string
 * @property Carbon|null $expected_date
 * @property string|null $notes
 * @property string|null $rejection_reason
 * @property string|null $cancel_reason
 * @property Carbon|null $submitted_at
 * @property Carbon|null $approved_at
 * @property Carbon|null $rejected_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $received_at
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class PurchaseOrder extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepurchase_order';

    protected $fillable = [
        'number', 'supplier_id', 'status', 'currency', 'total', 'expected_date', 'notes',
        'rejection_reason', 'cancel_reason', 'submitted_at', 'approved_at', 'rejected_at',
        'cancelled_at', 'received_at', 'closed_at',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'expected_date' => 'date',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'received_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function money(): Money
    {
        return Money::of((string) $this->total, $this->currency);
    }

    public function statusEnum(): PurchaseOrderStatus
    {
        return PurchaseOrderStatus::from($this->status);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'supplier_id' => $this->supplier_id,
            'status' => $this->status,
            'total' => $this->money()->amount(),
            'currency' => $this->currency,
            'expected_date' => $this->expected_date?->toDateString(),
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'cancel_reason' => $this->cancel_reason,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
