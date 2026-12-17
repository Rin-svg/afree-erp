<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts;

/** Vue publique d'un entrepôt, sûre à exposer aux autres modules. */
final readonly class WarehouseSummary
{
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public bool $isDefault,
    ) {}
}
