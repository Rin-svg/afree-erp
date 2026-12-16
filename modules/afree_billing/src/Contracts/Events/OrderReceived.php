<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a receipt was recorded against a billing order, totally or
 * partially. Other modules subscribe to "billing.order_received.v1".
 */
final readonly class OrderReceived implements IntegrationEvent
{
    public function __construct(
        public string $orderId,
        public string $number,
        public string $receiptId,
        public string $receiptNumber,
        public string $status,
    ) {}

    public static function eventName(): string
    {
        return 'billing.order_received';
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
            'receipt_id' => $this->receiptId,
            'receipt_number' => $this->receiptNumber,
            'status' => $this->status,
        ];
    }
}
