<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Adjustments;

/**
 * Port: reads the theoretical (book) quantity of a product in a warehouse.
 * Implemented on top of the stock levels (Maeva's part); tests use a fake.
 */
interface StockLevels
{
    /** Quantity on hand, "0.000" when the product is not stocked there. */
    public function quantityOnHand(string $productId, string $warehouseId): string;
}
