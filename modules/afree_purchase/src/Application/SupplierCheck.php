<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Purchase\Domain\PurchaseInvalid;

/**
 * Checks a supplier through the public contract of afree_partners: the
 * purchase module never reads the partners' tables. An order can only be
 * placed with an active supplier of the current organization.
 */
final class SupplierCheck
{
    public function __construct(private readonly PartnerDirectory $partners) {}

    /** @throws PurchaseInvalid */
    public function assertActiveSupplier(string $supplierId): PartnerSummary
    {
        $supplierId = trim($supplierId);

        if ($supplierId === '') {
            throw PurchaseInvalid::missingSupplier();
        }

        $supplier = $this->partners->lookup($supplierId);

        if ($supplier === null) {
            throw PurchaseInvalid::unknownSupplier($supplierId);
        }

        if ($supplier->status !== 'active') {
            throw PurchaseInvalid::archivedSupplier($supplierId);
        }

        if (! $supplier->isSupplier) {
            throw PurchaseInvalid::supplierIsNotSupplier($supplierId);
        }

        return $supplier;
    }
}
