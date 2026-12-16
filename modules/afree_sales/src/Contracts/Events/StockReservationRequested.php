<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: the seller validated a sales order and asks afree_inventory to
 * reserve the stock of its storable lines, following ADR 0005 (no shared
 * transaction between modules). The payload matches what
 * Afree\Inventory\Listeners\ReserveStockForSalesOrder expects.
 */
final readonly class StockReservationRequested implements IntegrationEvent
{
    /**
     * @param  list<array{sales_order_line_id: string, product_id: string, warehouse_id: string, quantity: string}>  $lines
     */
    public function __construct(
        public string $salesOrderId,
        public array $lines,
    ) {}

    public static function eventName(): string
    {
        return 'sales.stock_reservation_requested';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'sales_order_id' => $this->salesOrderId,
            'lines' => $this->lines,
        ];
    }
}
