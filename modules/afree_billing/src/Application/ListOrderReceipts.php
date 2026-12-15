<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Infrastructure\BillingReceipt;
use Illuminate\Database\Eloquent\Collection;

final class ListOrderReceipts
{
    public function __construct(private readonly BillingRecords $records) {}

    public function __invoke(string $orderId): Collection
    {
        return $this->records->receipts($this->records->order($orderId));
    }
}
