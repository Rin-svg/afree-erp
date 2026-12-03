<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Modules\Exceptions\ModuleStateException;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\Migrator;

final class LaravelModuleMigrator implements ModuleMigrator
{
    public function __construct(
        private readonly Migrator $migrator,
        private readonly ConnectionResolverInterface $connections,
    ) {}

    public function install(DiscoveredModule $module): void
    {
        $migrationPath = $module->manifest->migrationsPath();

        if ($migrationPath === null) {
            return;
        }

        $migrationDirectory = ModulePath::resolve($module->path, $migrationPath, directory: true);
        $connection = $this->connections->connection($this->migrator->getConnection());
        $schema = $connection->getSchemaBuilder();
        $existingTables = $schema->getTableListing(schemaQualified: false);

        $this->migrator->run([$migrationDirectory], ['pretend' => false]);

        $createdTables = array_diff(
            $schema->getTableListing(schemaQualified: false),
            $existingTables,
        );
        $unprefixedTables = array_values(array_filter(
            $createdTables,
            static fn (string $table): bool => ! str_starts_with($table, $module->manifest->tablePrefix),
        ));

        if ($unprefixedTables !== []) {
            throw new ModuleStateException(
                'Module ['.$module->manifest->id.'] created tables without declared prefix ['.
                $module->manifest->tablePrefix.']: ['.implode(', ', $unprefixedTables).'].',
            );
        }
    }
}
