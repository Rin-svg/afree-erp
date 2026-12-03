<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class FixtureDependencyProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_fixture_dependency';
    }
}
