<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Settings;

interface ModuleSettings
{
    public function get(string $moduleId, string $key, mixed $default = null): mixed;

    /**
     * The value must be JSON-serializable.
     */
    public function set(string $moduleId, string $key, mixed $value): void;
}
