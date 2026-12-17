<?php

declare(strict_types=1);

use Afree\Inventory\Http\AlertPageController;
use Afree\Inventory\Http\ForecastPageController;
use Afree\Inventory\Http\InventoryWebController;
use Afree\Inventory\Http\ReservationPageController;
use Afree\Inventory\Http\StocktakePageController;
use Afree\Inventory\Http\WarehousePageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReservationPageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.reservations');

Route::get('/forecast', [ForecastPageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.forecast');

Route::post('/reservations/{reservation}/release', [ReservationPageController::class, 'release'])
    ->whereUuid('reservation')
    ->middleware('can:inventory.reservation.manage')
    ->name('inventory.web.reservations.release');

Route::get('/stock', [InventoryWebController::class, 'stock'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.stock');

Route::get('/movements', [InventoryWebController::class, 'movements'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.movements');
Route::post('/movements', [InventoryWebController::class, 'storeMovement'])
    ->middleware('can:inventory.movement.create')
    ->name('inventory.web.movements.store');

Route::get('/warehouses', [WarehousePageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.warehouses');

Route::get('/warehouses/create', [WarehousePageController::class, 'create'])
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.create');

Route::post('/warehouses', [WarehousePageController::class, 'store'])
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.store');

Route::get('/warehouses/{warehouse}/edit', [WarehousePageController::class, 'edit'])
    ->whereUuid('warehouse')
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.edit');

Route::patch('/warehouses/{warehouse}', [WarehousePageController::class, 'update'])
    ->whereUuid('warehouse')
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.update');

Route::post('/warehouses/{warehouse}/archive', [WarehousePageController::class, 'archive'])
    ->whereUuid('warehouse')
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.archive');

Route::delete('/warehouses/{warehouse}', [InventoryWebController::class, 'destroyWarehouse'])
    ->whereUuid('warehouse')
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.destroy');

Route::get('/alerts', [AlertPageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.alerts');

Route::post('/alerts/thresholds', [AlertPageController::class, 'store'])
    ->middleware('can:inventory.alert.manage')
    ->name('inventory.web.alerts.thresholds.store');

Route::post('/alerts/thresholds/{threshold}/delete', [AlertPageController::class, 'destroy'])
    ->whereUuid('threshold')
    ->middleware('can:inventory.alert.manage')
    ->name('inventory.web.alerts.thresholds.destroy');

Route::get('/stocktakes', [StocktakePageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.stocktakes');

Route::get('/stocktakes/create', [StocktakePageController::class, 'create'])
    ->middleware('can:inventory.adjustment.create')
    ->name('inventory.web.stocktakes.create');

Route::post('/stocktakes', [StocktakePageController::class, 'store'])
    ->middleware('can:inventory.adjustment.create')
    ->name('inventory.web.stocktakes.store');

Route::get('/stocktakes/{adjustment}', [StocktakePageController::class, 'show'])
    ->whereUuid('adjustment')
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.stocktakes.show');

Route::post('/stocktakes/{adjustment}/validate', [StocktakePageController::class, 'validateStocktake'])
    ->whereUuid('adjustment')
    ->middleware('can:inventory.adjustment.validate')
    ->name('inventory.web.stocktakes.validate');

Route::post('/stocktakes/{adjustment}/cancel', [StocktakePageController::class, 'cancel'])
    ->whereUuid('adjustment')
    ->middleware('can:inventory.adjustment.create')
    ->name('inventory.web.stocktakes.cancel');

Route::get('/forecast', [ForecastPageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.forecast');

Route::post('/forecast/receipts', [ForecastPageController::class, 'store'])
    ->middleware('can:inventory.movement.create')
    ->name('inventory.web.forecast.receipts.store');

Route::post('/forecast/receipts/{receipt}/receive', [ForecastPageController::class, 'receive'])
    ->whereUuid('receipt')
    ->middleware('can:inventory.movement.create')
    ->name('inventory.web.forecast.receipts.receive');

Route::post('/forecast/receipts/{receipt}/cancel', [ForecastPageController::class, 'cancel'])
    ->whereUuid('receipt')
    ->middleware('can:inventory.movement.create')
    ->name('inventory.web.forecast.receipts.cancel');
