<?php

declare(strict_types=1);

namespace Afree\Sales\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Sales\Domain\SalesOrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Sales order (commande client). Internal to afree_sales: other modules use
 * the public SalesOrderDirectory contract instead.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $number
 * @property string $customer_id
 * @property string $customer_name
 * @property string|null $quote_id
 * @property string $status
 * @property string $stock_status
 * @property string $currency
 * @property string $subtotal numeric(14,2) as a decimal string
 * @property string $tax_total numeric(14,2) as a decimal string
 * @property string $total numeric(14,2) as a decimal string
 * @property Carbon|null $expected_delivery_date
 * @property string|null $notes
 * @property string|null $cancel_reason
 * @property Carbon|null $validated_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $delivered_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class SalesOrder extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public const string STOCK_NOT_REQUIRED = 'not_required';

    public const string STOCK_PENDING = 'pending';

    public const string STOCK_RESERVED = 'reserved';

    public const string STOCK_REFUSED = 'refused';

    protected $table = 'afreesales_order';

    protected $fillable = [
        'number', 'customer_id', 'customer_name', 'quote_id', 'status', 'stock_status', 'currency',
        'subtotal', 'tax_total', 'total', 'expected_delivery_date', 'notes', 'cancel_reason',
        'validated_at', 'cancelled_at', 'delivered_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'expected_delivery_date' => 'date',
        'validated_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function money(): Money
    {
        return Money::of((string) $this->total, $this->currency);
    }

    public function statusEnum(): SalesOrderStatus
    {
        return SalesOrderStatus::from($this->status);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->customer_name,
            'quote_id' => $this->quote_id,
            'status' => $this->status,
            'stock_status' => $this->stock_status,
            'currency' => $this->currency,
            'subtotal' => bcadd((string) $this->subtotal, '0', 2),
            'tax_total' => bcadd((string) $this->tax_total, '0', 2),
            'total' => $this->money()->amount(),
            'expected_delivery_date' => $this->expected_delivery_date?->toDateString(),
            'notes' => $this->notes,
            'cancel_reason' => $this->cancel_reason,
            'validated_at' => $this->validated_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
