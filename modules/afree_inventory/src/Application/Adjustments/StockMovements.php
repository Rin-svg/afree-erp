<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Adjustments;

/**
 * Port: records one adjustment movement. Implemented on top of the movement
 * service (Maeva's part); tests use a fake.
 */
interface StockMovements
{
    /**
     * @param  string  $signedQuantity  "+" adds stock, "-" removes it, e.g. "-2.000"
     */
    public function recordAdjustment(string $productId, string $warehouseId, string $signedQuantity, string $adjustmentId, ?string $userId): void;
}
