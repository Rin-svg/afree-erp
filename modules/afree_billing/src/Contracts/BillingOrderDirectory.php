<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts;

interface BillingOrderDirectory
{
    public function exists(string $orderId): bool;

    public function lookup(string $orderId): ?BillingOrderSummary;
}
