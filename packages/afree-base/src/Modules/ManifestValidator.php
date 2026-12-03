<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use Throwable;

final class ManifestValidator
{
    private readonly object $schema;

    public function __construct(string $schemaPath)
    {
        $contents = file_get_contents($schemaPath);

        if ($contents === false) {
            throw new InvalidManifestException("Unable to read module schema at [{$schemaPath}].");
        }

        try {
            $schema = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new InvalidManifestException(
                "The module schema at [{$schemaPath}] is not valid JSON.",
                previous: $exception,
            );
        }

        if (! is_object($schema)) {
            throw new InvalidManifestException("The module schema at [{$schemaPath}] must be a JSON object.");
        }

        $this->schema = $schema;
    }

    public function validateFile(string $manifestPath, string $modulePath): ModuleManifest
    {
        $contents = file_get_contents($manifestPath);

        if ($contents === false) {
            throw new InvalidManifestException("Unable to read manifest [{$manifestPath}].");
        }

        try {
            $data = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new InvalidManifestException(
                "Manifest [{$manifestPath}] is not valid JSON: {$exception->getMessage()}",
                previous: $exception,
            );
        }

        if (! is_object($data)) {
            throw new InvalidManifestException("Manifest [{$manifestPath}] must contain a JSON object.");
        }

        $validator = new Validator;
        $result = $validator->validate($data, $this->schema);

        if (! $result->isValid()) {
            $details = (new ErrorFormatter)->format($result->error());

            throw new InvalidManifestException(
                'Manifest validation failed for ['.$manifestPath.']: '.json_encode(
                    $details,
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ),
            );
        }

        $array = json_decode(
            json_encode($data, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $manifest = ModuleManifest::fromArray($array, $modulePath);

        foreach ($manifest->routeFiles() as $type => $relativePath) {
            if ($type !== 'prefix') {
                ModulePath::resolve($modulePath, $relativePath, directory: false);
            }
        }

        $this->assertPermissionsBelongToModule($array['permissions'] ?? [], $manifest, $manifestPath);
        $this->assertEventsBelongToModule($manifest, $manifestPath);
        $this->assertMenusAreConsistent($manifest, $manifestPath);

        $migrationPath = $manifest->migrationsPath();

        if ($migrationPath !== null) {
            ModulePath::resolve($modulePath, $migrationPath, directory: true);
        }

        $openApiPath = $manifest->openApiPath();

        if ($openApiPath !== null) {
            ModulePath::resolve($modulePath, $openApiPath, directory: false, extensions: ['yaml', 'yml']);
        }

        return $manifest;
    }

    /**
     * Menu ids are prefixed by the module, parents refer to an entry of the
     * same module, and a menu permission must be one the module declares.
     */
    private function assertMenusAreConsistent(ModuleManifest $manifest, string $manifestPath): void
    {
        $ids = [];

        foreach ($manifest->menus() as $menu) {
            if (! str_starts_with($menu['id'], $manifest->shortName().'.')) {
                throw new InvalidManifestException(
                    "Menu [{$menu['id']}] in [{$manifestPath}] must start with [{$manifest->shortName()}.].",
                );
            }

            if (isset($ids[$menu['id']])) {
                throw new InvalidManifestException("Menu [{$menu['id']}] is declared twice in [{$manifestPath}].");
            }

            $ids[$menu['id']] = true;

            if (isset($menu['permission']) && ! isset($manifest->permissions()[$menu['permission']])) {
                throw new InvalidManifestException(
                    "Menu [{$menu['id']}] in [{$manifestPath}] references undeclared permission [{$menu['permission']}] that the module does not declare.",
                );
            }
        }

        foreach ($manifest->menus() as $menu) {
            if (isset($menu['parent']) && ! isset($ids[$menu['parent']])) {
                throw new InvalidManifestException(
                    "Menu [{$menu['id']}] in [{$manifestPath}] has an unknown parent [{$menu['parent']}].",
                );
            }
        }
    }

    /**
     * A module only publishes events named after itself, and its listeners
     * live in its own namespace.
     */
    private function assertEventsBelongToModule(ModuleManifest $manifest, string $manifestPath): void
    {
        foreach ($manifest->publishedEvents() as $event) {
            if (! str_starts_with($event, $manifest->shortName().'.')) {
                throw new InvalidManifestException(
                    "Published event [{$event}] in [{$manifestPath}] must start with [{$manifest->shortName()}.].",
                );
            }
        }

        foreach ($manifest->subscriptions() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if (! str_starts_with($listener, $manifest->namespace.'\\')) {
                    throw new InvalidManifestException(
                        "Listener [{$listener}] for [{$event}] in [{$manifestPath}] must belong to namespace [{$manifest->namespace}].",
                    );
                }
            }
        }
    }

    /**
     * Permission codes follow "<module>.<resource>.<action>" where <module> is
     * the declaring module's short name, so two modules can never declare the
     * same code and a module cannot grant itself another module's rights.
     *
     * @param  list<array{code: string, label: string}>  $permissions
     */
    private function assertPermissionsBelongToModule(array $permissions, ModuleManifest $manifest, string $manifestPath): void
    {
        $seen = [];

        foreach ($permissions as $permission) {
            $code = $permission['code'];

            if (! str_starts_with($code, $manifest->shortName().'.')) {
                throw new InvalidManifestException(
                    "Permission [{$code}] in [{$manifestPath}] must start with [{$manifest->shortName()}.].",
                );
            }

            if (isset($seen[$code])) {
                throw new InvalidManifestException("Permission [{$code}] is declared twice in [{$manifestPath}].");
            }

            $seen[$code] = true;
        }
    }
}
