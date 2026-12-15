<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use DateTimeImmutable;

final readonly class PurchaseOrderApproved
{
    public function __construct(
        public string $orderId,
        public string $approvedBy,
        public DateTimeImmutable $occurredAt,
    ) {
    }
}
