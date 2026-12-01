<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Illuminate\Database\Migrations\Migrator;

final class LaravelModuleMigrator implements ModuleMigrator
{
    public function __construct(
        private readonly Migrator $migrator,
    ) {}

    public function install(DiscoveredModule $module): void
    {
        $migrationPath = $module->manifest->migrationsPath();

        if ($migrationPath === null) {
            return;
        }

        $migrationDirectory = ModulePath::resolve($module->path, $migrationPath, directory: true);

        $this->migrator->run([$migrationDirectory], ['pretend' => false]);
    }
}
