<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Alerts;

/**
 * Port: available quantity (on hand minus reserved) of a product in a
 * warehouse. Implemented on top of the stock levels; tests use a fake.
 */
interface AvailableStock
{
    /** Decimal string with three decimals, "0.000" when nothing is stocked. */
    public function available(string $warehouseId, string $productId): string;
}
