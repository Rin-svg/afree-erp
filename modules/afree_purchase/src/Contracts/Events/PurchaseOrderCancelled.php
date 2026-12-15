<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use DateTimeImmutable;

final readonly class PurchaseOrderCancelled
{
    public function __construct(
        public string $orderId,
        public ?string $reason,
        public DateTimeImmutable $occurredAt,
    ) {
    }
}