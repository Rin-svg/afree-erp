<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Billing\Domain\BillingInvalid;

final class SupplierCheck
{
    public function __construct(private readonly PartnerDirectory $partners) {}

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
