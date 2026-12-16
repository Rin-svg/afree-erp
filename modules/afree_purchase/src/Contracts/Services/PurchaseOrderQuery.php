<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Services;

use Afree\Purchase\Contracts\Dto\PurchaseOrderSummary;

interface PurchaseOrderQuery
{
    public function findById(string $id): ?PurchaseOrderSummary;

    public function exists(string $id): bool;

    /**
     * @return list<PurchaseOrderSummary>
     */
    public function findOpenBySupplier(string $supplierId): array;
}
