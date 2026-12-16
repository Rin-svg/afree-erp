<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Inventory\Domain\Reservations\Quantity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Minimum quantity wanted for a product in a warehouse. Internal to afree_inventory.
 *
 * @property string $id
 * @property string $warehouse_id
 * @property string $product_id
 * @property string $minimum_quantity
 * @property bool $is_below
 * @property string|null $last_available_quantity
 * @property Carbon|null $last_alerted_at
 */
final class StockThreshold extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_stock_thresholds';

    protected $fillable = ['warehouse_id', 'product_id', 'minimum_quantity', 'is_below', 'last_available_quantity', 'last_alerted_at'];

    protected $casts = [
        'is_below' => 'boolean',
        'last_alerted_at' => 'immutable_datetime',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'warehouse_id' => $this->warehouse_id,
            'product_id' => $this->product_id,
            'minimum_quantity' => Quantity::fromDecimal((string) $this->minimum_quantity)->toDecimal(),
            'is_below' => $this->is_below,
            'last_available_quantity' => $this->last_available_quantity === null
                ? null
                : Quantity::fromDecimal((string) $this->last_available_quantity)->toDecimal(),
            'last_alerted_at' => $this->last_alerted_at?->toIso8601String(),
        ];
    }
}
