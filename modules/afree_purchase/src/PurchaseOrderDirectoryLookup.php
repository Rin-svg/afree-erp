<?php

declare(strict_types=1);

namespace Afree\Purchase;

use Afree\Purchase\Contracts\PurchaseOrderDirectory;
use Afree\Purchase\Contracts\PurchaseOrderSummary;
use Afree\Purchase\Infrastructure\PurchaseOrder;

/** Implementation of the public contract, registered through the manifest. */
final class PurchaseOrderDirectoryLookup implements PurchaseOrderDirectory
{
    public function exists(string $orderId): bool
    {
        return PurchaseOrder::query()->whereKey($orderId)->exists();
    }

    public function lookup(string $orderId): ?PurchaseOrderSummary
    {
        /** @var PurchaseOrder|null $order */
        $order = PurchaseOrder::query()->find($orderId);

        if ($order === null) {
            return null;
        }

        return new PurchaseOrderSummary(
            $order->id,
            $order->number,
            $order->supplier_id,
            $order->status,
            $order->money(),
        );
    }
}
