<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts;

/**
 * Invoice-safe snapshot of a sales order line, including delivery progress.
 */
final readonly class SalesOrderLineSummary
{
    public function __construct(
        public string $id,
        public string $productId,
        public string $description,
        public string $quantityOrdered,
        public string $quantityDelivered,
        public string $unitPrice,
        public string $taxRate,
    ) {}
}
