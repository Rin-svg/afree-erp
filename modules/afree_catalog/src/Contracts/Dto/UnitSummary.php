<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

/**
 * Unité de mesure (sac, kg, heure...). $decimals = nombre de décimales autorisées pour la quantité.
 *
 * @since 0.1
 */
final readonly class UnitSummary
{
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public ?string $symbol,
        public int $decimals,
    ) {}
}
