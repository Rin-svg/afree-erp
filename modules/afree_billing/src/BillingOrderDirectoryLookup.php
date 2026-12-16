<?php

declare(strict_types=1);

namespace Afree\Billing;

use Afree\Billing\Contracts\BillingOrderDirectory;
use Afree\Billing\Contracts\BillingOrderSummary;
use Afree\Billing\Infrastructure\BillingOrder;

/** Implementation of the public contract, registered through the manifest. */
final class BillingOrderDirectoryLookup implements BillingOrderDirectory
{
    public function exists(string $orderId): bool
    {
        return BillingOrder::query()->whereKey($orderId)->exists();
    }

    public function lookup(string $orderId): ?BillingOrderSummary
    {
        /** @var BillingOrder|null $order */
        $order = BillingOrder::query()->find($orderId);

        if ($order === null) {
            return null;
        }

        return new BillingOrderSummary(
            $order->id,
            $order->number,
            $order->supplier_id,
            $order->status,
            $order->money(),
        );
    }
}
