<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Dto;

final readonly class PurchaseOrderLineSummary
{
    public function __construct(
        public string $id,
        public ?string $productId,
        public string $description,
        public string $quantityOrdered,
        public string $quantityReceived,
        public string $unitPrice,
        public string $lineTotal,
    ) {
    }
}