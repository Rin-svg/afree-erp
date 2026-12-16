<?php

declare(strict_types=1);

namespace Afree\Org;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class OrgServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_org';
    }
}
