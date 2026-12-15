<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts;

use Afree\Base\Contracts\Money\Money;

/**
 * Read-only view of a purchase order, safe to hand over to other modules
 * through the PurchaseOrderDirectory contract. It never exposes the Eloquent
 * model.
 */
final readonly class PurchaseOrderSummary
{
    public function __construct(
        public string $id,
        public string $number,
        public string $supplierId,
        public string $status,
        public Money $total,
    ) {}

    public function isApproved(): bool
    {
        return $this->status === 'approved' || $this->status === 'received' || $this->status === 'closed';
    }
}
