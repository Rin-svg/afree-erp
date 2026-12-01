<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

final readonly class DiscoveredModule
{
    public function __construct(
        public ModuleManifest $manifest,
        public string $path,
    ) {}
}
