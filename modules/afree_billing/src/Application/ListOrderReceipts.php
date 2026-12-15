<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Infrastructure\BillingReceipt;
use Illuminate\Database\Eloquent\Collection;

/** Lists the receipts of a billing order, oldest first. */
final class ListOrderReceipts
{
    public function __construct(private readonly BillingRecords $records) {}

    /** @return Collection<int, BillingReceipt> */
    public function __invoke(string $orderId): Collection
    {
        return $this->records->receipts($this->records->order($orderId));
    }
}
