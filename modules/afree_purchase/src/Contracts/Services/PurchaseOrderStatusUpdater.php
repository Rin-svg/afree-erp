<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Services;

interface PurchaseOrderStatusUpdater
{
    public function markApproved(string $orderId): void;

    public function markPartiallyReceived(string $orderId): void;

    public function markReceived(string $orderId): void;

    public function markCancelled(string $orderId): void;
}
