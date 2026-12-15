<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts;

/**
 * Public contract of afree_purchase: other modules (for example billing for
 * supplier invoices) check a purchase order through this interface instead of
 * reading the module's tables. Lookups always run inside the current
 * organization.
 */
interface PurchaseOrderDirectory
{
    public function exists(string $orderId): bool;

    /** Returns null when the order does not exist in the current organization. */
    public function lookup(string $orderId): ?PurchaseOrderSummary;
}
