<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Purchase\Infrastructure\PurchaseReceipt;

/** Reads one goods receipt of the current organization. */
final class GetReceipt
{
    public function __construct(private readonly PurchaseRecords $records) {}

    public function __invoke(string $receiptId): PurchaseReceipt
    {
        return $this->records->receipt($receiptId);
    }
}
