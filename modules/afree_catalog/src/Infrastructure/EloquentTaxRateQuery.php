<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Catalog\Contracts\Dto\TaxRateSummary;
use Afree\Catalog\Contracts\Services\TaxRateQuery;

final class EloquentTaxRateQuery implements TaxRateQuery
{
    public function findById(string $taxRateId): ?TaxRateSummary
    {
        return TaxRate::query()->find($taxRateId)?->toSummary();
    }

    public function getDefault(): ?TaxRateSummary
    {
        return TaxRate::query()->where('is_default', true)->orderBy('code')->first()?->toSummary();
    }

    public function all(): array
    {
        $allTaxRates = [];
        foreach (TaxRate::query()->orderBy('code')->get() as $taxRate) {
            $allTaxRates[] = $taxRate->toSummary();
        }

        return $allTaxRates;
    }
}
