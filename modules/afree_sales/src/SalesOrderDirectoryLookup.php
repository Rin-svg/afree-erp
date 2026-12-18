<?php

declare(strict_types=1);

namespace Afree\Sales;

use Afree\Sales\Contracts\SalesOrderDirectory;
use Afree\Sales\Contracts\SalesOrderLineSummary;
use Afree\Sales\Contracts\SalesOrderSummary;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;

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

        $lines = SalesOrderLine::query()
            ->where('order_id', $order->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(static fn (SalesOrderLine $line): SalesOrderLineSummary => new SalesOrderLineSummary(
                (string) $line->id,
                (string) $line->product_id,
                (string) $line->name,
                (string) $line->quantity,
                (string) $line->delivered_quantity,
                (string) $line->unit_price,
                (string) $line->tax_rate,
            ))
            ->values()
            ->all();

        return new SalesOrderSummary(
            $order->id,
            $order->number,
            $order->customer_id,
            $order->status,
            $order->money(),
            $order->customer_name,
            $lines,
        );
    }
}
