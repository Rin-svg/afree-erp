<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Testing;

use Afree\Catalog\Contracts\Dto\TaxRateSummary;
use Afree\Catalog\Contracts\Services\TaxRateQuery;

final class InMemoryTaxRateQuery implements TaxRateQuery
{
    /** @var array<string, TaxRateSummary> */
    private array $taxRatesById = [];

    public function addTaxRate(TaxRateSummary $taxRate): self
    {
        $this->taxRatesById[$taxRate->id] = $taxRate;

        return $this;
    }

    public function findById(string $taxRateId): ?TaxRateSummary
    {
        return $this->taxRatesById[$taxRateId] ?? null;
    }

    public function getDefault(): ?TaxRateSummary
    {
        foreach ($this->taxRatesById as $taxRate) {
            if ($taxRate->isDefault) {
                return $taxRate;
            }
        }

        return null;
    }

    public function all(): array
    {
        $allTaxRates = array_values($this->taxRatesById);
        usort($allTaxRates, static fn (TaxRateSummary $first, TaxRateSummary $second): int => strcmp($first->code, $second->code));

        return $allTaxRates;
    }
}
