<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * The available quantity of a product in a warehouse went under its minimum.
 * Sent once per crossing; purchase and reporting may listen to it.
 */
final readonly class StockLevelLow implements IntegrationEvent
{
    public function __construct(
        public string $productId,
        public string $warehouseId,
        public string $quantityAvailable,
        public string $minimumQuantity,
    ) {}

    public static function eventName(): string
    {
        return 'inventory.stock_level_low';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'product_id' => $this->productId,
            'warehouse_id' => $this->warehouseId,
            'quantity_available' => $this->quantityAvailable,
            'minimum_quantity' => $this->minimumQuantity,
        ];
    }
}
