<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Inventory\Domain\Quantity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Counted quantity of one product. expected_quantity and difference are
 * filled at validation. Internal to afree_inventory.
 *
 * @property string $id
 * @property string $adjustment_id
 * @property string $product_id
 * @property int $position
 * @property string $counted_quantity
 * @property string|null $expected_quantity
 * @property string|null $difference
 */
final class AdjustmentLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_adjustment_lines';

    protected $fillable = ['adjustment_id', 'product_id', 'position', 'counted_quantity', 'expected_quantity', 'difference'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'product_id' => $this->product_id,
            'counted_quantity' => Quantity::of((string) $this->counted_quantity)->format(),
            'expected_quantity' => $this->expected_quantity === null ? null : Quantity::of((string) $this->expected_quantity)->format(),
            'difference' => $this->difference === null ? null : Quantity::of((string) $this->difference)->format(),
        ];
    }
}
