<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Modules\ModuleRegistry;
use Afree\Reporting\Application\SourceAvailability;
use Afree\Reporting\Domain\SourceModule;

/** Lit l'état des modules dans le registre du socle. */
final class ModuleRegistrySourceAvailability implements SourceAvailability
{
    /** @var list<string>|null */
    private ?array $activeModuleIds = null;

    public function __construct(
        private readonly ModuleRegistry $registry,
    ) {}

    public function isAvailable(SourceModule $source): bool
    {
        $this->activeModuleIds ??= $this->registry->activeModuleIds();

        return in_array($source->value, $this->activeModuleIds, true);
    }
}
