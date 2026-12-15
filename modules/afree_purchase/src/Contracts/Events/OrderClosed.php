<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a fully received purchase order was closed.
 * Other modules subscribe to "purchase.order_closed.v1".
 */
final readonly class OrderClosed implements IntegrationEvent
{
    public function __construct(
        public string $orderId,
        public string $number,
    ) {}

    public static function eventName(): string
    {
        return 'purchase.order_closed';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'order_id' => $this->orderId,
            'number' => $this->number,
        ];
    }
}
