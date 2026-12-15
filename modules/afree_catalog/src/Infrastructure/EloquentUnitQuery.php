<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Catalog\Contracts\Dto\UnitSummary;
use Afree\Catalog\Contracts\Services\UnitQuery;

final class EloquentUnitQuery implements UnitQuery
{
    public function findById(string $unitId): ?UnitSummary
    {
        return Unit::query()->find($unitId)?->toSummary();
    }

    public function all(): array
    {
        $allUnits = [];
        foreach (Unit::query()->orderBy('code')->get() as $unit) {
            $allUnits[] = $unit->toSummary();
        }

        return $allUnits;
    }
}
