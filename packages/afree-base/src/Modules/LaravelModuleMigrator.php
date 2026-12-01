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
        $migrationDirectory = $module->path.DIRECTORY_SEPARATOR.'migrations';

        if (! is_dir($migrationDirectory)) {
            return;
        }

        $this->migrator->run([$migrationDirectory], ['pretend' => false]);
    }
}
