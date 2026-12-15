<?php

declare(strict_types=1);

namespace Afree\Catalog;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_catalog';
    }
}
