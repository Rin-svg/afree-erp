<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Navigation;

final readonly class MenuItem
{
    public function __construct(
        public string $id,
        public string $moduleId,
        public string $label,
        public string $route,
        public ?string $permission,
    ) {}
}
