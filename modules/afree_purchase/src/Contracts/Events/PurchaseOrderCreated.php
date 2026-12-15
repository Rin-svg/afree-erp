<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use DateTimeImmutable;

final readonly class PurchaseOrderCreated
{
    public function __construct(
        public string $orderId,
        public string $reference,
        public string $supplierId,
        public string $totalAmount,
        public string $currency,
        public DateTimeImmutable $occurredAt,
    ) {
    }
}