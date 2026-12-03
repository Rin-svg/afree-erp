<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Storage;

interface ModuleStorage
{
    public function put(string $moduleId, string $path, string $contents): void;

    public function get(string $moduleId, string $path): string;

    public function exists(string $moduleId, string $path): bool;

    public function delete(string $moduleId, string $path): bool;
}
