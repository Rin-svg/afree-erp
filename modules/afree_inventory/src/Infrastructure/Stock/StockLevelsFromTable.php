<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Stock;

use Afree\Inventory\Application\Adjustments\StockLevels;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\StockLevel;

/**
 * Book quantity of a product in a warehouse, read from inventory_stock_levels
 * (Maeva's table). Organization scoping comes from BelongsToOrganization.
 */
final class StockLevelsFromTable implements StockLevels
{
    public function quantityOnHand(string $productId, string $warehouseId): string
    {
        $onHand = StockLevel::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity_on_hand');

        return Quantity::of((string) ($onHand ?? '0'))->format();
    }
}
