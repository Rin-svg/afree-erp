<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Sales\Infrastructure\SalesOrder;

/** Returns one sales order of the current organization or a not-found error. */
final class GetOrder
{
    public function __construct(private readonly SalesRecords $records) {}

    public function __invoke(string $orderId): SalesOrder
    {
        return $this->records->order($orderId);
    }
}
