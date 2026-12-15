<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** Annulation de commande envoyée par sales (faux de test). */
final readonly class SalesOrderCancelled implements IntegrationEvent
{
    public function __construct(
        public string $salesOrderId,
    ) {}

    public static function eventName(): string
    {
        return 'sales.order_cancelled';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return ['sales_order_id' => $this->salesOrderId];
    }
}
