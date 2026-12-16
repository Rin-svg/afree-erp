<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts;

use Afree\Base\Contracts\Money\Money;

/**
 * Read-only view of a sales order, safe to hand over to other modules through
 * the SalesOrderDirectory contract. It never exposes the Eloquent model.
 */
final readonly class SalesOrderSummary
{
    public function __construct(
        public string $id,
        public string $number,
        public string $customerId,
        public string $status,
        public Money $total,
    ) {}

    public function isConfirmed(): bool
    {
        return in_array($this->status, ['validated', 'partially_delivered', 'delivered'], true);
    }
}
