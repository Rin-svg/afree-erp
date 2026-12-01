<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

interface ModuleMigrator
{
    public function install(DiscoveredModule $module): void;
}
