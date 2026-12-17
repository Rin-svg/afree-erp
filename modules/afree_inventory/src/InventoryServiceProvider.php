<?php

declare(strict_types=1);

namespace Afree\Inventory;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Inventory\Application\Adjustments\StockLevels;
use Afree\Inventory\Application\Adjustments\StockMovements;
use Afree\Inventory\Application\Alerts\AvailableStock;
use Afree\Inventory\Contracts\WarehouseDirectory;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\Infrastructure\EloquentStockLedger;
use Afree\Inventory\Infrastructure\EloquentWarehouseDirectory;
use Afree\Inventory\Infrastructure\Stock\AdjustmentMovements;
use Afree\Inventory\Infrastructure\Stock\AvailableStockFromTable;
use Afree\Inventory\Infrastructure\Stock\StockLevelsFromTable;

final class InventoryServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_inventory';
    }

    public function register(): void
    {
        $this->app->bind(StockLedger::class, EloquentStockLedger::class);
        $this->app->bind(WarehouseDirectory::class, EloquentWarehouseDirectory::class);

        // Adjustments and stock alerts read and change the real stock (leandrafouda72).
        $this->app->bind(StockLevels::class, StockLevelsFromTable::class);
        $this->app->bind(StockMovements::class, AdjustmentMovements::class);
        $this->app->bind(AvailableStock::class, AvailableStockFromTable::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'afree_inventory');
    }
}
