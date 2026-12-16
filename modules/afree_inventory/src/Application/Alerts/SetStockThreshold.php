<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Alerts;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Infrastructure\Models\StockThreshold;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes the minimum of a product in a warehouse, then checks the
 * stock at once: a product already under its new minimum is alerted now.
 */
final class SetStockThreshold
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CheckStockLevel $checkStockLevel,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $warehouseId, string $productId, string $minimumQuantity): StockThreshold
    {
        if (! Warehouse::query()->whereKey($warehouseId)->exists()) {
            throw ValidationException::withMessages(['warehouse_id' => "Cet entrepôt n'existe pas."]);
        }

        $minimum = Quantity::fromDecimal($minimumQuantity)->toDecimal();

        $threshold = $this->database->transaction(function () use ($warehouseId, $productId, $minimum): StockThreshold {
            $threshold = StockThreshold::query()->firstOrNew([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
            ]);
            $before = $threshold->exists ? ['minimum_quantity' => $threshold->minimum_quantity] : null;

            $threshold->minimum_quantity = $minimum;
            $threshold->save();

            $this->audit->record('inventory.stock_threshold.set', 'inventory_stock_thresholds', $threshold->id, [
                'before' => $before,
                'after' => ['warehouse_id' => $warehouseId, 'product_id' => $productId, 'minimum_quantity' => $minimum],
            ]);

            return $threshold;
        });

        ($this->checkStockLevel)($warehouseId, $productId);

        return $threshold->refresh();
    }
}
