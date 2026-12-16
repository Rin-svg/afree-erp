<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts;

/**
 * Public contract of afree_sales: other modules (for example billing, for
 * customer invoices) check a sales order through this interface instead of
 * reading the module's tables. Lookups always run inside the current
 * organization.
 */
interface SalesOrderDirectory
{
    public function exists(string $orderId): bool;

    /** Returns null when the order does not exist in the current organization. */
    public function lookup(string $orderId): ?SalesOrderSummary;
}
