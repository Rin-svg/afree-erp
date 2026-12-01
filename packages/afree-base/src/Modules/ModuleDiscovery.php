<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Modules\Exceptions\InvalidManifestException;

final class ModuleDiscovery
{
    public function __construct(
        private readonly string $modulesPath,
        private readonly ManifestValidator $validator,
    ) {}

    /**
     * @return list<DiscoveredModule>
     */
    public function discover(): array
    {
        $root = realpath($this->modulesPath);

        if ($root === false || ! is_dir($root)) {
            throw new InvalidManifestException("Modules directory does not exist: [{$this->modulesPath}].");
        }

        $directories = glob($root.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR);

        if ($directories === false) {
            throw new InvalidManifestException("Unable to enumerate modules directory [{$root}].");
        }

        $modules = [];

        foreach ($directories as $directory) {
            if (is_link($directory)) {
                throw new InvalidManifestException("Module directories cannot be symbolic links: [{$directory}].");
            }

            $modulePath = realpath($directory);

            if ($modulePath === false || dirname($modulePath) !== $root) {
                throw new InvalidManifestException("Module path escapes the configured directory: [{$directory}].");
            }

            $manifestPath = $modulePath.DIRECTORY_SEPARATOR.'module.json';

            if (! is_file($manifestPath)) {
                throw new InvalidManifestException(
                    "Module directory [{$modulePath}] is missing its required module.json manifest.",
                );
            }

            if (is_link($manifestPath)) {
                throw new InvalidManifestException("Module manifests cannot be symbolic links: [{$manifestPath}].");
            }

            $manifest = $this->validator->validateFile($manifestPath, $modulePath);

            if (basename($modulePath) !== $manifest->id) {
                throw new InvalidManifestException(
                    'Module directory ['.basename($modulePath)."] does not match manifest id [{$manifest->id}].",
                );
            }

            $modules[] = new DiscoveredModule($manifest, $modulePath);
        }

        usort(
            $modules,
            static fn (DiscoveredModule $left, DiscoveredModule $right): int => $left->manifest->id <=> $right->manifest->id,
        );

        return $modules;
    }
}
