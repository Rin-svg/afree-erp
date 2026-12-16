<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Infrastructure\BillingReceipt;

/** Reads one goods receipt of the current organization. */
final class GetReceipt
{
    public function __construct(private readonly BillingRecords $records) {}

    public function __invoke(string $receiptId): BillingReceipt
    {
        return $this->records->receipt($receiptId);
    }
}
