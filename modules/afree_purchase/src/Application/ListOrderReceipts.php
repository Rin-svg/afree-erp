<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Purchase\Infrastructure\PurchaseReceipt;
use Illuminate\Database\Eloquent\Collection;

/** Lists the receipts of a purchase order, oldest first. */
final class ListOrderReceipts
{
    public function __construct(private readonly PurchaseRecords $records) {}

    /** @return Collection<int, PurchaseReceipt> */
    public function __invoke(string $orderId): Collection
    {
        return $this->records->receipts($this->records->order($orderId));
    }
}
