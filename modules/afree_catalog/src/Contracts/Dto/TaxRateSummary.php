<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

/**
 * Taux de TVA. Le taux est une chaîne décimale en pourcentage ("19.2500").
 *
 * @since 0.1
 */
final readonly class TaxRateSummary
{
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public string $rate,
        public bool $isDefault,
    ) {}
}
