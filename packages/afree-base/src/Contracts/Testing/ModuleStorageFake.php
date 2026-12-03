<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Testing;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Storage\ModuleStorage;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use RuntimeException;

final class ModuleStorageFake implements ModuleStorage
{
    /** @var array<string, string> */
    private array $files = [];

    public function __construct(
        private readonly OrganizationContext $organizations,
    ) {}

    public static function install(Container $container): self
    {
        $fake = new self($container->make(OrganizationContext::class));
        $container->instance(ModuleStorage::class, $fake);

        return $fake;
    }

    public function put(string $moduleId, string $path, string $contents): void
    {
        $this->files[$this->key($moduleId, $path)] = $contents;
    }

    public function get(string $moduleId, string $path): string
    {
        $key = $this->key($moduleId, $path);

        return $this->files[$key] ?? throw new RuntimeException(
            "Unable to read module file [{$moduleId}/{$path}].",
        );
    }

    public function exists(string $moduleId, string $path): bool
    {
        return array_key_exists($this->key($moduleId, $path), $this->files);
    }

    public function delete(string $moduleId, string $path): bool
    {
        $key = $this->key($moduleId, $path);

        if (! array_key_exists($key, $this->files)) {
            return false;
        }

        unset($this->files[$key]);

        return true;
    }

    private function key(string $moduleId, string $path): string
    {
        if (preg_match('/\Aafree_[a-z]+(?:_[a-z]+)*\z/', $moduleId) !== 1) {
            throw new InvalidArgumentException("Invalid module id [{$moduleId}].");
        }

        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*(?:\/[A-Za-z0-9][A-Za-z0-9._-]*)*\z/', $path) !== 1) {
            throw new InvalidArgumentException("Invalid module storage path [{$path}].");
        }

        return $this->organizations->require()."\0".$moduleId."\0".$path;
    }
}
