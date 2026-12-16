<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Stock;

use Afree\Inventory\Application\Alerts\AvailableStock;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\StockLevel;

/**
 * Available quantity = on hand - reserved, read from inventory_stock_levels.
 */
final class AvailableStockFromTable implements AvailableStock
{
    public function available(string $warehouseId, string $productId): string
    {
        $level = StockLevel::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first(['quantity_on_hand', 'quantity_reserved']);

        if ($level === null) {
            return '0.000';
        }

        $available = Quantity::of((string) $level->getAttribute('quantity_on_hand'))
            ->minus(Quantity::of((string) $level->getAttribute('quantity_reserved')));

        return $available->isNegative() ? '0.000' : $available->format();
    }
}
