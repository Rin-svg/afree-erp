<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Events;

use DateTimeImmutable;

final readonly class GoodsReceived
{
    public function __construct(
        public string $orderId,
        public string $receiptId,
        public string $warehouseId,
        public bool $isComplete,
        public DateTimeImmutable $occurredAt,
    ) {
    }
}


