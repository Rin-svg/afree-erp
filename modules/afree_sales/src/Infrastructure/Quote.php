<?php

declare(strict_types=1);

namespace Afree\Sales\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Sales\Domain\SalesQuoteStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Sales quote (devis). Internal to afree_sales.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $number
 * @property string $customer_id
 * @property string $customer_name
 * @property string $status
 * @property string $currency
 * @property string $subtotal numeric(14,2) as a decimal string
 * @property string $tax_total numeric(14,2) as a decimal string
 * @property string $total numeric(14,2) as a decimal string
 * @property Carbon|null $valid_until
 * @property string|null $notes
 * @property string|null $rejection_reason
 * @property string|null $cancel_reason
 * @property Carbon|null $sent_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $rejected_at
 * @property Carbon|null $cancelled_at
 * @property string|null $converted_order_id
 * @property string|null $crm_opportunity_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Quote extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreesales_quote';

    protected $fillable = [
        'number', 'customer_id', 'customer_name', 'status', 'currency', 'subtotal', 'tax_total', 'total',
        'valid_until', 'notes', 'rejection_reason', 'cancel_reason', 'sent_at', 'accepted_at',
        'rejected_at', 'cancelled_at', 'converted_order_id', 'crm_opportunity_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function money(): Money
    {
        return Money::of((string) $this->total, $this->currency);
    }

    public function statusEnum(): SalesQuoteStatus
    {
        return SalesQuoteStatus::from($this->status);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->customer_name,
            'status' => $this->status,
            'currency' => $this->currency,
            'subtotal' => bcadd((string) $this->subtotal, '0', 2),
            'tax_total' => bcadd((string) $this->tax_total, '0', 2),
            'total' => $this->money()->amount(),
            'valid_until' => $this->valid_until?->toDateString(),
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'cancel_reason' => $this->cancel_reason,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'converted_order_id' => $this->converted_order_id,
            'crm_opportunity_id' => $this->crm_opportunity_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
