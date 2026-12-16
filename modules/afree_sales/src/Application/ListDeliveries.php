<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Sales\Infrastructure\Delivery;
use Illuminate\Database\Eloquent\Collection;

/** Lists deliveries of an order, oldest first. */
final class ListDeliveries
{
    public function __construct(private readonly SalesRecords $records) {}

    /** @return Collection<int, Delivery> */
    public function __invoke(string $orderId): Collection
    {
        return $this->records->deliveries($this->records->order($orderId));
    }
}
