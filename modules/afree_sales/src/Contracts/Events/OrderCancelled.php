<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a sales order was cancelled. afree_inventory listens to it to
 * release the reservations of the order ("sales.order_cancelled.v1").
 */
final readonly class OrderCancelled implements IntegrationEvent
{
    public function __construct(
        public string $salesOrderId,
        public string $orderNumber,
        public ?string $reason,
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
        return [
            'sales_order_id' => $this->salesOrderId,
            'order_number' => $this->orderNumber,
            'reason' => $this->reason,
        ];
    }
}
