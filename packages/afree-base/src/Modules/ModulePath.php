<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Modules\Exceptions\InvalidManifestException;

final class ModulePath
{
    public static function resolve(string $modulePath, string $relativePath, bool $directory): string
    {
        $pattern = $directory
            ? '/\A[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*\z/'
            : '/\A[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*\.php\z/';

        if (! preg_match($pattern, $relativePath)) {
            throw new InvalidManifestException("Module path [{$relativePath}] must be a safe relative path.");
        }

        $root = realpath($modulePath);

        if ($root === false || ! is_dir($root)) {
            throw new InvalidManifestException("Module directory [{$modulePath}] does not exist.");
        }

        $path = $root;

        foreach (explode('/', $relativePath) as $segment) {
            $path .= DIRECTORY_SEPARATOR.$segment;

            if (is_link($path)) {
                throw new InvalidManifestException("Module paths cannot contain symbolic links: [{$path}].");
            }
        }

        $resolved = realpath($path);

        if (
            $resolved === false
            || ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)
            || ($directory ? ! is_dir($resolved) : ! is_file($resolved))
        ) {
            $type = $directory ? 'directory' : 'file';

            throw new InvalidManifestException(
                "Declared module {$type} [{$relativePath}] does not exist inside [{$root}].",
            );
        }

        return $resolved;
    }
}
