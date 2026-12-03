<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Illuminate\Database\Migrations\Migrator;

final class LaravelModuleMigrator implements ModuleMigrator
{
    public function __construct(
        private readonly Migrator $migrator,
        private readonly TablePrefixGuard $guard,
    ) {}

    public function install(DiscoveredModule $module): void
    {
        $migrationPath = $module->manifest->migrationsPath();

        if ($migrationPath === null) {
            return;
        }

        $migrationDirectory = ModulePath::resolve($module->path, $migrationPath, directory: true);
        $this->guard->guard(
            $this->migrator->resolveConnection($this->migrator->getConnection()),
            $module->manifest->id,
            $module->manifest->tablePrefix,
            fn (): array => $this->migrator->run([$migrationDirectory], ['pretend' => false]),
        );
    }
}
