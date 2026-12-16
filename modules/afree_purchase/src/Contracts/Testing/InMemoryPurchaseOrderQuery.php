<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Testing;

use Afree\Purchase\Contracts\Dto\PurchaseOrderSummary;
use Afree\Purchase\Contracts\Services\PurchaseOrderQuery;

final class InMemoryPurchaseOrderQuery implements PurchaseOrderQuery
{
    /**
     * @var array<string, PurchaseOrderSummary>
     */
    private array $orders = [];

    public function add(PurchaseOrderSummary $order): void
    {
        $this->orders[$order->id] = $order;
    }

    public function findById(string $id): ?PurchaseOrderSummary
    {
        return $this->orders[$id] ?? null;
    }

    public function exists(string $id): bool
    {
        return isset($this->orders[$id]);
    }

    /**
     * @return list<PurchaseOrderSummary>
     */
    public function findOpenBySupplier(string $supplierId): array
    {
        $openStatuses = ['draft', 'pending_approval', 'approved', 'partially_received'];
        $result = [];

        foreach ($this->orders as $order) {
            if ($order->supplierId !== $supplierId) {
                continue;
            }

            if (in_array($order->status, $openStatuses, true)) {
                $result[] = $order;
            }
        }

        return $result;
    }
}
