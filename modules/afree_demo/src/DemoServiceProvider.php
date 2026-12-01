<?php

declare(strict_types=1);

namespace Afree\Demo;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class DemoServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_demo';
    }
}
