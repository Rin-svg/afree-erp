<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a billing order was rejected with a mandatory reason.
 * Other modules subscribe to "billing.order_rejected.v1".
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
        return 'billing.order_rejected';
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
