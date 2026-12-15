<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a purchase order was cancelled.
 * Other modules subscribe to "purchase.order_cancelled.v1".
 */
final readonly class OrderCancelled implements IntegrationEvent
{
    public function __construct(
        public string $orderId,
        public string $number,
        public ?string $reason,
    ) {}

    public static function eventName(): string
    {
        return 'purchase.order_cancelled';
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
