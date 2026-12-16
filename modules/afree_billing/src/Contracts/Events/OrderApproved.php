<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a billing order was approved and may be received.
 * Other modules subscribe to "billing.order_approved.v1".
 */
final readonly class OrderApproved implements IntegrationEvent
{
    public function __construct(
        public string $orderId,
        public string $number,
        public string $supplierId,
        public string $total,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'billing.order_approved';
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
            'supplier_id' => $this->supplierId,
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }
}
