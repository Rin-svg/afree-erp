<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts;

use Afree\Base\Contracts\Money\Money;

final readonly class BillingOrderSummary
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
