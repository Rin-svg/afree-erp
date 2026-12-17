<?php

declare(strict_types=1);

use Afree\Inventory\Http\AdjustmentController;
use Afree\Inventory\Http\Controllers\MovementController;
use Afree\Inventory\Http\Controllers\StockController;
use Afree\Inventory\Http\ForecastController;
use Afree\Inventory\Http\ReservationController;
use Afree\Inventory\Http\StockAlertController;
use Afree\Inventory\Http\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_inventory',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['warehouse' => $uuid, 'adjustment' => $uuid, 'threshold' => $uuid])
    ->group(static function (): void {
        Route::get('/warehouses', [WarehouseController::class, 'index'])->middleware('can:inventory.stock.read');
        Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])->middleware('can:inventory.stock.read');
        Route::post('/warehouses', [WarehouseController::class, 'store'])->middleware('can:inventory.warehouse.manage');
        Route::patch('/warehouses/{warehouse}', [WarehouseController::class, 'update'])->middleware('can:inventory.warehouse.manage');
        Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])->middleware('can:inventory.warehouse.manage');

        Route::get('/reservations', [ReservationController::class, 'index'])
            ->middleware('can:inventory.stock.read')
            ->name('inventory.reservations.index');

        Route::post('/reservations', [ReservationController::class, 'store'])
            ->middleware('can:inventory.reservation.manage')
            ->name('inventory.reservations.store');

        Route::post('/reservations/{reservation}/release', [ReservationController::class, 'release'])
            ->whereUuid('reservation')
            ->middleware('can:inventory.reservation.manage')
            ->name('inventory.reservations.release');

        // Stock prévisionnel : commandé, acheté, disponible, seuil.
        Route::get('/forecast', [ForecastController::class, 'index'])
            ->middleware('can:inventory.stock.read')
            ->name('inventory.forecast.index');

        // Stocks et mouvements (Maeva)
        Route::get('/stock', [StockController::class, 'index'])
            ->middleware('can:inventory.stock.read')
            ->name('inventory.stock.index');
        Route::post('/movements', [MovementController::class, 'store'])
            ->middleware('can:inventory.movement.create')
            ->name('inventory.movements.store');

        // Adjustments and physical inventory (leandrafouda72)
        Route::get('/adjustments', [AdjustmentController::class, 'index'])->middleware('can:inventory.stock.read');
        Route::get('/adjustments/{adjustment}', [AdjustmentController::class, 'show'])->middleware('can:inventory.stock.read');
        Route::post('/adjustments', [AdjustmentController::class, 'store'])->middleware('can:inventory.adjustment.create');
        Route::post('/adjustments/{adjustment}/validate', [AdjustmentController::class, 'validateAdjustment'])->middleware('can:inventory.adjustment.validate');
        Route::post('/adjustments/{adjustment}/cancel', [AdjustmentController::class, 'cancel'])->middleware('can:inventory.adjustment.create');

        // Stock alerts (leandrafouda72)
        Route::get('/stock-alerts', [StockAlertController::class, 'alerts'])->middleware('can:inventory.stock.read');
        Route::get('/thresholds', [StockAlertController::class, 'thresholds'])->middleware('can:inventory.stock.read');
        Route::post('/thresholds', [StockAlertController::class, 'store'])->middleware('can:inventory.alert.manage');
        Route::delete('/thresholds/{threshold}', [StockAlertController::class, 'destroy'])->middleware('can:inventory.alert.manage');
    });
