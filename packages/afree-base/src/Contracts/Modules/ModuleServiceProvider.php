<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Modules;

use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract public static function declaredModuleId(): string;
}
