<?php

declare(strict_types=1);

namespace Afree\Base\Storage;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Storage\ModuleStorage;
use Illuminate\Contracts\Filesystem\Factory;
use InvalidArgumentException;
use RuntimeException;

final class LaravelModuleStorage implements ModuleStorage
{
    public function __construct(
        private readonly Factory $filesystems,
        private readonly OrganizationContext $organizations,
    ) {}

    public function put(string $moduleId, string $path, string $contents): void
    {
        $stored = $this->filesystems->disk('local')->put($this->scopedPath($moduleId, $path), $contents);

        if ($stored === false) {
            throw new RuntimeException("Unable to store module file [{$moduleId}/{$path}].");
        }
    }

    public function get(string $moduleId, string $path): string
    {
        $contents = $this->filesystems->disk('local')->get($this->scopedPath($moduleId, $path));

        if (! is_string($contents)) {
            throw new RuntimeException("Unable to read module file [{$moduleId}/{$path}].");
        }

        return $contents;
    }

    public function exists(string $moduleId, string $path): bool
    {
        return $this->filesystems->disk('local')->exists($this->scopedPath($moduleId, $path));
    }

    public function delete(string $moduleId, string $path): bool
    {
        return $this->filesystems->disk('local')->delete($this->scopedPath($moduleId, $path));
    }

    private function scopedPath(string $moduleId, string $path): string
    {
        if (preg_match('/\Aafree_[a-z]+(?:_[a-z]+)*\z/', $moduleId) !== 1) {
            throw new InvalidArgumentException("Invalid module id [{$moduleId}].");
        }

        if (
            preg_match(
                '/\A[A-Za-z0-9][A-Za-z0-9._-]*(?:\/[A-Za-z0-9][A-Za-z0-9._-]*)*\z/',
                $path,
            ) !== 1
        ) {
            throw new InvalidArgumentException("Invalid module storage path [{$path}].");
        }

        return 'modules/'.$this->organizations->require().'/'.$moduleId.'/'.$path;
    }
}
