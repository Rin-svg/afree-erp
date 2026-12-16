<?php

declare(strict_types=1);

use Afree\Inventory\Http\Controllers\MovementController;
use Afree\Inventory\Http\Controllers\StockController;
use Afree\Inventory\Http\AdjustmentController;
use Afree\Inventory\Http\ReservationController;
use Afree\Inventory\Http\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_inventory',
        'status' => 'active',
    ],
]);

// --- Maeva : stocks et mouvements ---
Route::middleware('auth:sanctum')->group(static function (): void {
    Route::name('inventory.stock.index')->get('/stock', [StockController::class, 'index'])
        ->middleware('can:inventory.stock.read');
    Route::name('inventory.movements.store')->post('/movements', [MovementController::class, 'store'])
        ->middleware('can:inventory.movement.create');
});
$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['warehouse' => $uuid, 'adjustment' => $uuid])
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

        // Adjustments and physical inventory (leandrafouda72)
        Route::get('/adjustments', [AdjustmentController::class, 'index'])->middleware('can:inventory.stock.read');
        Route::get('/adjustments/{adjustment}', [AdjustmentController::class, 'show'])->middleware('can:inventory.stock.read');
        Route::post('/adjustments', [AdjustmentController::class, 'store'])->middleware('can:inventory.adjustment.create');
        Route::post('/adjustments/{adjustment}/validate', [AdjustmentController::class, 'validateAdjustment'])->middleware('can:inventory.adjustment.validate');
        Route::post('/adjustments/{adjustment}/cancel', [AdjustmentController::class, 'cancel'])->middleware('can:inventory.adjustment.create');
    });
