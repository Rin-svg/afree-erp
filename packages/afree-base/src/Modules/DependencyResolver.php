<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Base\Modules\Exceptions\DependencyException;
use Composer\Semver\Semver;

final readonly class DependencyResolver
{
    /**
     * @param  array<string, string>  $coreVersions
     */
    public function __construct(
        private array $coreVersions = ['afree_base' => ModuleServiceProvider::CONTRACT_VERSION],
        private string $erpVersion = '0.1.0',
    ) {}

    /**
     * @param  list<DiscoveredModule>  $modules
     * @return list<DiscoveredModule>
     */
    public function resolve(array $modules): array
    {
        $byId = [];
        $prefixes = [];

        foreach ($modules as $module) {
            $manifest = $module->manifest;

            if (isset($byId[$manifest->id])) {
                throw new DependencyException("Duplicate module id [{$manifest->id}].");
            }

            if (isset($prefixes[$manifest->tablePrefix])) {
                throw new DependencyException(
                    "Modules [{$prefixes[$manifest->tablePrefix]}] and [{$manifest->id}] use the same table prefix [{$manifest->tablePrefix}].",
                );
            }

            $this->assertConstraint(
                $manifest->id,
                PHP_VERSION,
                $manifest->phpConstraint,
                'PHP',
            );

            $byId[$manifest->id] = $module;
            $prefixes[$manifest->tablePrefix] = $manifest->id;
        }

        $dependencies = [];

        foreach ($byId as $id => $module) {
            $manifest = $module->manifest;
            $dependencies[$id] = [];

            if ($id === 'afree_base') {
                throw new DependencyException('The core package afree_base must not be declared as a business module.');
            }

            if (! isset($manifest->requiredDependencies['afree_base'])) {
                throw new DependencyException("Module [{$id}] must declare [afree_base] as a required dependency.");
            }

            $this->assertConstraint($id, $this->erpVersion, $manifest->erpConstraint, 'Afree-ERP');

            foreach ($manifest->requiredDependencies as $dependencyId => $constraint) {
                $this->assertDependency($id, $dependencyId, $constraint, $byId, true, $dependencies[$id]);
            }

            foreach ($manifest->optionalDependencies as $dependencyId => $constraint) {
                if (isset($manifest->requiredDependencies[$dependencyId])) {
                    throw new DependencyException(
                        "Module [{$id}] declares [{$dependencyId}] as both required and optional.",
                    );
                }

                $this->assertDependency($id, $dependencyId, $constraint, $byId, false, $dependencies[$id]);
            }

            sort($dependencies[$id], SORT_STRING);
        }

        $ordered = [];
        $temporary = [];
        $permanent = [];

        $visit = function (string $id, array $trail = []) use (&$visit, &$ordered, &$temporary, &$permanent, $dependencies, $byId): void {
            if (isset($permanent[$id])) {
                return;
            }

            if (isset($temporary[$id])) {
                $trail[] = $id;

                throw new DependencyException('Dependency cycle detected: '.implode(' -> ', $trail).'.');
            }

            $temporary[$id] = true;

            foreach ($dependencies[$id] as $dependencyId) {
                $visit($dependencyId, [...$trail, $id]);
            }

            unset($temporary[$id]);
            $permanent[$id] = true;
            $ordered[] = $byId[$id];
        };

        $moduleIds = array_keys($byId);
        sort($moduleIds, SORT_STRING);

        foreach ($moduleIds as $id) {
            $visit($id);
        }

        return $ordered;
    }

    /**
     * @param  array<string, DiscoveredModule>  $byId
     * @param  list<string>  $resolved
     */
    private function assertDependency(
        string $moduleId,
        string $dependencyId,
        string $constraint,
        array $byId,
        bool $required,
        array &$resolved,
    ): void {
        $version = isset($byId[$dependencyId])
            ? $byId[$dependencyId]->manifest->version
            : ($this->coreVersions[$dependencyId] ?? null);

        if ($version === null) {
            if ($required) {
                throw new DependencyException("Module [{$moduleId}] requires missing module [{$dependencyId}].");
            }

            return;
        }

        $this->assertConstraint($moduleId, $version, $constraint, $dependencyId);

        if (isset($byId[$dependencyId])) {
            $resolved[] = $dependencyId;
        }
    }

    private function assertConstraint(string $moduleId, string $version, string $constraint, string $dependency): void
    {
        try {
            $satisfies = Semver::satisfies($version, $constraint);
        } catch (\UnexpectedValueException $exception) {
            throw new DependencyException(
                "Module [{$moduleId}] declares invalid version constraint [{$constraint}] for [{$dependency}].",
                previous: $exception,
            );
        }

        if (! $satisfies) {
            throw new DependencyException(
                "Module [{$moduleId}] requires [{$dependency}] {$constraint}, but version [{$version}] is available.",
            );
        }
    }
}
