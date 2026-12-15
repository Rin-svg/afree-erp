<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a billing order was created as a draft.
 * Other modules subscribe to "billing.order_created.v1".
 */
final readonly class OrderCreated implements IntegrationEvent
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
        return 'billing.order_created';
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
