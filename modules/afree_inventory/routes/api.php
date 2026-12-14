<?php

declare(strict_types=1);

use Afree\Inventory\Http\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_inventory',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])->where(['warehouse' => $uuid])->group(static function (): void {
    // Warehouses (leandrafouda72)
    Route::get('/warehouses', [WarehouseController::class, 'index'])->middleware('can:inventory.stock.read');
    Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])->middleware('can:inventory.stock.read');
    Route::post('/warehouses', [WarehouseController::class, 'store'])->middleware('can:inventory.warehouse.manage');
    Route::patch('/warehouses/{warehouse}', [WarehouseController::class, 'update'])->middleware('can:inventory.warehouse.manage');
    Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])->middleware('can:inventory.warehouse.manage');
});
