<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Services;

use Afree\Catalog\Contracts\Dto\TaxRateSummary;

/** @since 0.1 */
interface TaxRateQuery
{
    public function findById(string $taxRateId): ?TaxRateSummary;

    public function getDefault(): ?TaxRateSummary;

    /** @return list<TaxRateSummary> triés par code */
    public function all(): array;
}
