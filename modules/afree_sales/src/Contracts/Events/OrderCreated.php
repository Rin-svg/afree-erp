<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a sales order was created as a draft.
 * Other modules subscribe to "sales.order_created.v1".
 */
final readonly class OrderCreated implements IntegrationEvent
{
    public function __construct(
        public string $orderId,
        public string $number,
        public string $customerId,
        public string $total,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'sales.order_created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'order_id' => $this->orderId,
            'order_number' => $this->number,
            'customer_id' => $this->customerId,
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }
}
