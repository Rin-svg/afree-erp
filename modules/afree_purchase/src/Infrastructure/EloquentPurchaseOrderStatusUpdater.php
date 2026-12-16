<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Purchase\Contracts\Services\PurchaseOrderStatusUpdater;
use Afree\Purchase\Domain\PurchaseOrderStatus;

final class EloquentPurchaseOrderStatusUpdater implements PurchaseOrderStatusUpdater
{
    public function markApproved(string $orderId): void
    {
        PurchaseOrder::query()->whereKey($orderId)->update([
            'status' => PurchaseOrderStatus::Approved->value,
            'approved_at' => now(),
        ]);
    }

    public function markPartiallyReceived(string $orderId): void
    {
        PurchaseOrder::query()->whereKey($orderId)->update([
            'status' => PurchaseOrderStatus::PartiallyReceived->value,
        ]);
    }

    public function markReceived(string $orderId): void
    {
        PurchaseOrder::query()->whereKey($orderId)->update([
            'status' => PurchaseOrderStatus::Received->value,
        ]);
    }

    public function markCancelled(string $orderId): void
    {
        PurchaseOrder::query()->whereKey($orderId)->update([
            'status' => PurchaseOrderStatus::Cancelled->value,
            'cancelled_at' => now(),
        ]);
    }
}
