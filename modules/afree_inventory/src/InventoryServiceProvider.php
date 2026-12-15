<?php

declare(strict_types=1);

namespace Afree\Inventory;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\Infrastructure\EloquentStockLedger;

final class InventoryServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_inventory';
    }

    public function register(): void
    {
        $this->app->bind(StockLedger::class, EloquentStockLedger::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'afree_inventory');
    }
}
