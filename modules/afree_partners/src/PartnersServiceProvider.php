<?php

declare(strict_types=1);

namespace Afree\Partners;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class PartnersServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_partners';
    }
}
