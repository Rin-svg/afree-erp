<?php

declare(strict_types=1);

namespace Afree\Sales;

use Afree\Sales\Contracts\SalesOrderDirectory;
use Afree\Sales\Contracts\SalesOrderSummary;
use Afree\Sales\Infrastructure\SalesOrder;

/** Implementation of the public contract, registered through the manifest. */
final class SalesOrderDirectoryLookup implements SalesOrderDirectory
{
    public function exists(string $orderId): bool
    {
        return SalesOrder::query()->whereKey($orderId)->exists();
    }

    public function lookup(string $orderId): ?SalesOrderSummary
    {
        /** @var SalesOrder|null $order */
        $order = SalesOrder::query()->find($orderId);

        if ($order === null) {
            return null;
        }

        return new SalesOrderSummary(
            $order->id,
            $order->number,
            $order->customer_id,
            $order->status,
            $order->money(),
        );
    }
}
