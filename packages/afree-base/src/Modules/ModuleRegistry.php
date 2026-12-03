<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

interface ModuleRegistry
{
    public function state(string $moduleId): ?ModuleState;

    /**
     * @return list<string>
     */
    public function activeModuleIds(): array;

    public function recordDiscovered(ModuleManifest $manifest): void;

    public function markInstalled(ModuleManifest $manifest): void;

    public function markUpdated(ModuleManifest $manifest): void;

    public function markActive(ModuleManifest $manifest): void;

    public function markDisabled(ModuleManifest $manifest): void;

    public function markError(ModuleManifest $manifest, string $exceptionClass): void;
}
