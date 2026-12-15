<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Reporting;

use InvalidArgumentException;

/**
 * Valeur d'un indicateur, renvoyée par un KpiProvider.
 * La valeur est une chaîne ("1250000.00", "42") pour éviter les erreurs d'arrondi.
 */
final readonly class KpiValue
{
    public const string CODE_PATTERN = '/^[a-z][a-z0-9_]{1,63}$/';

    public function __construct(
        public string $code,
        public string $label,
        public ?string $value,
        public ?string $unit = null,
    ) {
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            throw new InvalidArgumentException("Invalid KPI code [{$code}].");
        }
    }
}
