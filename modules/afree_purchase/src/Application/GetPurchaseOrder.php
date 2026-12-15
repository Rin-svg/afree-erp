<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Purchase\Infrastructure\PurchaseOrder;

/** Reads one purchase order of the current organization. */
final class GetPurchaseOrder
{
    public function __construct(private readonly PurchaseRecords $records) {}

    public function __invoke(string $orderId): PurchaseOrder
    {
        return $this->records->order($orderId);
    }
}
