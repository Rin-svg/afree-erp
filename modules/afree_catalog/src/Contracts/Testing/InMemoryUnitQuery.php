<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Testing;

use Afree\Catalog\Contracts\Dto\UnitSummary;
use Afree\Catalog\Contracts\Services\UnitQuery;

final class InMemoryUnitQuery implements UnitQuery
{
    /** @var array<string, UnitSummary> */
    private array $unitsById = [];

    public function addUnit(UnitSummary $unit): self
    {
        $this->unitsById[$unit->id] = $unit;

        return $this;
    }

    public function findById(string $unitId): ?UnitSummary
    {
        return $this->unitsById[$unitId] ?? null;
    }

    public function all(): array
    {
        $allUnits = array_values($this->unitsById);
        usort($allUnits, static fn (UnitSummary $first, UnitSummary $second): int => strcmp($first->code, $second->code));

        return $allUnits;
    }
}
