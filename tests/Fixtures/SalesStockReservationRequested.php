<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** Demande de réservation envoyée par le module sales (faux de test). */
final readonly class SalesStockReservationRequested implements IntegrationEvent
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
