<?php

declare(strict_types=1);

namespace Afree\Base\Events\Modules;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ModuleDisabled implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $moduleId,
        public string $version,
    ) {}
}
