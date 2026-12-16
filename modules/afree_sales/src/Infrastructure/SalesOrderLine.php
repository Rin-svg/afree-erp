<?php

declare(strict_types=1);

namespace Afree\Sales\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ordered product line with its product snapshot. Internal to afree_sales.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $order_id
 * @property string $product_id
 * @property string $sku
 * @property string $name
 * @property string|null $unit_id
 * @property string|null $warehouse_id
 * @property bool $is_storable
 * @property string $quantity numeric(14,3) as a decimal string
 * @property string $delivered_quantity numeric(14,3) as a decimal string
 * @property string $unit_price numeric(14,2) as a decimal string
 * @property string $tax_rate numeric(7,4) as a decimal string
 * @property string $total_excl_tax numeric(14,2) as a decimal string
 * @property string $total_tax numeric(14,2) as a decimal string
 * @property string $total_incl_tax numeric(14,2) as a decimal string
 * @property string $reservation_status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class SalesOrderLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public const string RESERVATION_NONE = 'none';

    public const string RESERVATION_PENDING = 'pending';

    public const string RESERVATION_RESERVED = 'reserved';

    public const string RESERVATION_REFUSED = 'refused';

    protected $table = 'afreesales_order_line';

    protected $fillable = [
        'order_id', 'product_id', 'sku', 'name', 'unit_id', 'warehouse_id', 'is_storable', 'quantity',
        'delivered_quantity', 'unit_price', 'tax_rate', 'total_excl_tax', 'total_tax', 'total_incl_tax',
        'reservation_status',
    ];

    protected $casts = [
        'is_storable' => 'boolean',
        'quantity' => 'decimal:3',
        'delivered_quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'total_excl_tax' => 'decimal:2',
        'total_tax' => 'decimal:2',
        'total_incl_tax' => 'decimal:2',
    ];

    public function totalExclTaxMoney(string $currency): Money
    {
        return Money::of((string) $this->total_excl_tax, $currency);
    }

    public function totalTaxMoney(string $currency): Money
    {
        return Money::of((string) $this->total_tax, $currency);
    }

    public function totalInclTaxMoney(string $currency): Money
    {
        return Money::of((string) $this->total_incl_tax, $currency);
    }

    public function remainingQuantity(): string
    {
        return bcsub((string) $this->quantity, (string) $this->delivered_quantity, 3);
    }

    public function isFullyDelivered(): bool
    {
        return bccomp((string) $this->quantity, (string) $this->delivered_quantity, 3) <= 0;
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'name' => $this->name,
            'unit_id' => $this->unit_id,
            'warehouse_id' => $this->warehouse_id,
            'is_storable' => (bool) $this->is_storable,
            'quantity' => (string) $this->quantity,
            'delivered_quantity' => (string) $this->delivered_quantity,
            'remaining_quantity' => $this->remainingQuantity(),
            'unit_price' => bcadd((string) $this->unit_price, '0', 2),
            'tax_rate' => (string) $this->tax_rate,
            'total_excl_tax' => bcadd((string) $this->total_excl_tax, '0', 2),
            'total_tax' => bcadd((string) $this->total_tax, '0', 2),
            'total_incl_tax' => bcadd((string) $this->total_incl_tax, '0', 2),
            'reservation_status' => $this->reservation_status,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
