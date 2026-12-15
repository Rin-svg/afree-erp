<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Dto;

final readonly class PurchaseOrderSummary
{
    /**
     * @param list<PurchaseOrderLineSummary> $lines
     */
    public function __construct(
        public string $id,
        public string $reference,
        public string $supplierId,
        public string $supplierNameSnapshot,
        public string $status,
        public string $totalAmount,
        public string $currency,
        public ?string $expectedDeliveryDate,
        public array $lines,
    ) {
    }
}