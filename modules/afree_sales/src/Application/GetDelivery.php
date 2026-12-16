<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Sales\Infrastructure\Delivery;

/** Returns one delivery note of the current organization or a not-found error. */
final class GetDelivery
{
    public function __construct(private readonly SalesRecords $records) {}

    public function __invoke(string $deliveryId): Delivery
    {
        return $this->records->delivery($deliveryId);
    }
}
