<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: the customer rejected a sales quote.
 * Other modules subscribe to "sales.quote_rejected.v1".
 */
final readonly class QuoteRejected implements IntegrationEvent
{
    public function __construct(
        public string $quoteId,
        public string $number,
        public ?string $reason,
    ) {}

    public static function eventName(): string
    {
        return 'sales.quote_rejected';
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
            'reason' => $this->reason,
        ];
    }
}
