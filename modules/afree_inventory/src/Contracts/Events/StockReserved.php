<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** Le stock est réservé pour une ligne de commande. */
final readonly class StockReserved implements IntegrationEvent
{
    public function __construct(
        public string $reservationId,
        public string $salesOrderId,
        public ?string $salesOrderLineId,
        public string $productId,
        public string $warehouseId,
        public string $quantity,
    ) {}

    public static function eventName(): string
    {
        return 'inventory.stock_reserved';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'reservation_id' => $this->reservationId,
            'sales_order_id' => $this->salesOrderId,
            'sales_order_line_id' => $this->salesOrderLineId,
            'product_id' => $this->productId,
            'warehouse_id' => $this->warehouseId,
            'quantity' => $this->quantity,
        ];
    }
}
