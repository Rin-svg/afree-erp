<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a sales order was validated by the seller and is ready for
 * delivery and stock reservation. The payload follows the reporting contract
 * (modules/afree_reporting/docs/events.md).
 * Other modules subscribe to "sales.order_validated.v1".
 */
final readonly class OrderValidated implements IntegrationEvent
{
    /**
     * @param  list<array{product_id: string, product_name: string, quantity: string, total_excl_tax: string}>  $lines
     */
    public function __construct(
        public string $orderId,
        public string $orderNumber,
        public string $customerId,
        public string $customerName,
        public string $currency,
        public string $validatedAt,
        public array $lines,
    ) {}

    public static function eventName(): string
    {
        return 'sales.order_validated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'customer_id' => $this->customerId,
            'customer_name' => $this->customerName,
            'currency' => $this->currency,
            'validated_at' => $this->validatedAt,
            'lines' => $this->lines,
        ];
    }
}
