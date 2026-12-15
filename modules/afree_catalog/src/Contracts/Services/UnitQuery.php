<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Services;

use Afree\Catalog\Contracts\Dto\UnitSummary;

/** @since 0.1 */
interface UnitQuery
{
    public function findById(string $unitId): ?UnitSummary;

    /** @return list<UnitSummary> triés par code */
    public function all(): array;
}
