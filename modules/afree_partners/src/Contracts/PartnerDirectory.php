<?php

declare(strict_types=1);

namespace Afree\Partners\Contracts;

/**
 * Public contract of afree_partners: the CRM, sales, purchase and billing
 * modules check a partner through this interface instead of reading the
 * module's tables. Lookups always run inside the current organization.
 */
interface PartnerDirectory
{
    public function exists(string $partnerId): bool;

    /** Returns null when the partner does not exist in the current organization. */
    public function lookup(string $partnerId): ?PartnerSummary;

    /**
     * Finds active customers in the current organization for selection by other modules.
     *
     * @return list<PartnerSummary>
     */
    public function searchCustomers(?string $term = null, int $limit = 25): array;

    /**
     * Finds active suppliers in the current organization for selection by other modules.
     *
     * @return list<PartnerSummary>
     */
    public function searchSuppliers(?string $term = null, int $limit = 25): array;
}
