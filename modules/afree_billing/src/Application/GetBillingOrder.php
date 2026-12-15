<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Infrastructure\BillingOrder;

final class GetBillingOrder
{
    public function __construct(private readonly BillingRecords $records) {}

    public function __invoke(string $orderId): BillingOrder
    {
        return $this->records->order($orderId);
    }
}
