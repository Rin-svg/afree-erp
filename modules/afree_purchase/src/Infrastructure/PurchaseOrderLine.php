<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ordered product line with its product snapshot. Internal to afree_purchase.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $order_id
 * @property string $product_id
 * @property string $sku
 * @property string $name
 * @property string|null $unit_id
 * @property string $unit_price numeric(14,2) as a decimal string
 * @property string $quantity numeric(14,3) as a decimal string
 * @property string $received_quantity numeric(14,3) as a decimal string
 * @property string $line_total numeric(14,2) as a decimal string
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class PurchaseOrderLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepurchase_order_line';

    protected $fillable = [
        'order_id', 'product_id', 'sku', 'name', 'unit_id', 'unit_price',
        'quantity', 'received_quantity', 'line_total',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'quantity' => 'decimal:3',
        'received_quantity' => 'decimal:3',
        'line_total' => 'decimal:2',
    ];

    public function unitPriceMoney(): Money
    {
        return Money::of((string) $this->unit_price, 'XXX');
    }

    public function lineTotalMoney(string $currency): Money
    {
        return Money::of((string) $this->line_total, $currency);
    }

    public function remainingQuantity(): string
    {
        return bcsub((string) $this->quantity, (string) $this->received_quantity, 3);
    }

    public function isFullyReceived(): bool
    {
        return bccomp((string) $this->quantity, (string) $this->received_quantity, 3) <= 0;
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
            'unit_price' => bcadd((string) $this->unit_price, '0', 2),
            'quantity' => $this->quantity,
            'received_quantity' => $this->received_quantity,
            'remaining_quantity' => $this->remainingQuantity(),
            'line_total' => bcadd((string) $this->line_total, '0', 2),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
