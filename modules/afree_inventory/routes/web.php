<?php

declare(strict_types=1);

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

Route::get('/warehouses', [InventoryWebController::class, 'warehouses'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.warehouses');
Route::post('/warehouses', [InventoryWebController::class, 'storeWarehouse'])
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.store');
Route::delete('/warehouses/{warehouse}', [InventoryWebController::class, 'destroyWarehouse'])
    ->whereUuid('warehouse')
    ->middleware('can:inventory.warehouse.manage')
    ->name('inventory.web.warehouses.destroy');
