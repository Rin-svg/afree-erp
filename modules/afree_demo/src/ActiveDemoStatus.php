<?php

declare(strict_types=1);

namespace Afree\Demo;

use Afree\Demo\Contracts\DemoStatus;

final class ActiveDemoStatus implements DemoStatus
{
    public function status(): string
    {
        return 'active';
    }
}
