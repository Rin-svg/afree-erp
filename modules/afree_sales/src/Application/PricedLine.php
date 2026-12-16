<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

/**
 * Fully priced sales line, ready to be stored on a quote or an order line.
 * Amounts are decimal strings (never floats).
 */
final readonly class PricedLine
{
    public function __construct(
        public string $productId,
        public string $sku,
        public string $name,
        public ?string $unitId,
        public bool $isStorable,
        public string $quantity,
        public string $unitPrice,
        public string $taxRate,
        public string $totalExclTax,
        public string $totalTax,
        public string $totalInclTax,
    ) {}

    /** @return array<string, mixed> */
    public function lineValues(): array
    {
        return [
            'product_id' => $this->productId,
            'sku' => $this->sku,
            'name' => $this->name,
            'unit_id' => $this->unitId,
            'is_storable' => $this->isStorable,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'tax_rate' => $this->taxRate,
            'total_excl_tax' => $this->totalExclTax,
            'total_tax' => $this->totalTax,
            'total_incl_tax' => $this->totalInclTax,
        ];
    }
}
