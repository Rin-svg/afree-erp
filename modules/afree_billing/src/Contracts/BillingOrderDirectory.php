<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts;

/**
 * Public contract of afree_billing: other modules (for example billing for
 * supplier invoices) check a billing order through this interface instead of
 * reading the module's tables. Lookups always run inside the current
 * organization.
 */
interface BillingOrderDirectory
{
    public function exists(string $orderId): bool;

    /** Returns null when the order does not exist in the current organization. */
    public function lookup(string $orderId): ?BillingOrderSummary;
}
