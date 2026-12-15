<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a purchase order was rejected with a mandatory reason.
 * Other modules subscribe to "purchase.order_rejected.v1".
 */
final readonly class OrderRejected implements IntegrationEvent
{
    public function __construct(
        public string $orderId,
        public string $number,
        public string $reason,
    ) {}

    public static function eventName(): string
    {
        return 'purchase.order_rejected';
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
            'reason' => $this->reason,
        ];
    }
}
