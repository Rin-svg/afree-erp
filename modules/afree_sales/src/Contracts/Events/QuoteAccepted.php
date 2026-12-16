<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: the customer accepted a sales quote.
 * Other modules subscribe to "sales.quote_accepted.v1".
 */
final readonly class QuoteAccepted implements IntegrationEvent
{
    public function __construct(
        public string $quoteId,
        public string $number,
        public string $customerId,
        public string $total,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'sales.quote_accepted';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'quote_id' => $this->quoteId,
            'number' => $this->number,
            'customer_id' => $this->customerId,
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }
}
