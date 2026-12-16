<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a delivery was recorded for a sales order (partial or full).
 * Other modules subscribe to "sales.delivery_recorded.v1".
 */
final readonly class DeliveryRecorded implements IntegrationEvent
{
    /**
     * @param  list<array{order_line_id: string, product_id: string, quantity: string}>  $lines
     */
    public function __construct(
        public string $deliveryId,
        public string $number,
        public string $orderId,
        public string $orderNumber,
        public array $lines,
    ) {}

    public static function eventName(): string
    {
        return 'sales.delivery_recorded';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'delivery_id' => $this->deliveryId,
            'number' => $this->number,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'lines' => $this->lines,
        ];
    }
}
