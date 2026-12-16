<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Alerts;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Infrastructure\Models\StockThreshold;

/**
 * Removes a minimum: the product is no longer watched in that warehouse.
 */
final class RemoveStockThreshold
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function __invoke(string $thresholdId): void
    {
        /** @var StockThreshold $threshold */
        $threshold = StockThreshold::query()->findOrFail($thresholdId);
        $snapshot = $threshold->only(['warehouse_id', 'product_id', 'minimum_quantity']);
        $threshold->delete();

        $this->audit->record('inventory.stock_threshold.removed', 'inventory_stock_thresholds', $thresholdId, ['before' => $snapshot]);
    }
}
