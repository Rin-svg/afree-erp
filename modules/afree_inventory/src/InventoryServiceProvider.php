<?php

declare(strict_types=1);

namespace Afree\Inventory;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class InventoryServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_inventory';
    }
}
