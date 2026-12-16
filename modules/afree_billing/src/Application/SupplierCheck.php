<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Domain\BillingInvalid;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;

/**
 * Checks a supplier through the public contract of afree_partners: the
 * billing module never reads the partners' tables. An order can only be
 * placed with an active supplier of the current organization.
 */
final class SupplierCheck
{
    public function __construct(private readonly PartnerDirectory $partners) {}

    /** @throws BillingInvalid */
    public function assertActiveSupplier(string $supplierId): PartnerSummary
    {
        $supplierId = trim($supplierId);

        if ($supplierId === '') {
            throw BillingInvalid::missingSupplier();
        }

        $supplier = $this->partners->lookup($supplierId);

        if ($supplier === null) {
            throw BillingInvalid::unknownSupplier($supplierId);
        }

        if ($supplier->status !== 'active') {
            throw BillingInvalid::archivedSupplier($supplierId);
        }

        if (! $supplier->isSupplier) {
            throw BillingInvalid::supplierIsNotSupplier($supplierId);
        }

        return $supplier;
    }
}
