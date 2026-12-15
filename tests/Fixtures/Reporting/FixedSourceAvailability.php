<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

use Afree\Reporting\Application\SourceAvailability;
use Afree\Reporting\Domain\SourceModule;

/**
 * Simule les modules sources actifs : dans les tests, ventes, facturation,
 * stocks et RH ne sont pas installés, on décide donc lesquels sont « actifs ».
 */
final class FixedSourceAvailability implements SourceAvailability
{
    /** @param list<SourceModule> $available */
    public function __construct(private readonly array $available) {}

    public static function all(): self
    {
        return new self(SourceModule::cases());
    }

    public static function none(): self
    {
        return new self([]);
    }

    public function isAvailable(SourceModule $source): bool
    {
        return in_array($source, $this->available, true);
    }
}
