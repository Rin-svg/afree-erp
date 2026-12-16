<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Testing;

use Afree\Purchase\Contracts\Services\PurchaseOrderStatusUpdater;

final class InMemoryPurchaseOrderStatusUpdater implements PurchaseOrderStatusUpdater
{
    /**
     * @var array<string, list<array{status: string, at: string}>>
     */
    private array $updates = [];

    public function markApproved(string $orderId): void
    {
        $this->record($orderId, 'approved');
    }

    public function markPartiallyReceived(string $orderId): void
    {
        $this->record($orderId, 'partially_received');
    }

    public function markReceived(string $orderId): void
    {
        $this->record($orderId, 'received');
    }

    public function markCancelled(string $orderId): void
    {
        $this->record($orderId, 'cancelled');
    }

    /**
     * @return list<array{status: string, at: string}>
     */
    public function updatesFor(string $orderId): array
    {
        return $this->updates[$orderId] ?? [];
    }

    private function record(string $orderId, string $status): void
    {
        $this->updates[$orderId][] = ['status' => $status, 'at' => date(DATE_ATOM)];
    }
}
