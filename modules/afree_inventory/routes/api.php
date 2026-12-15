<?php

declare(strict_types=1);

use Afree\Inventory\Http\Controllers\MovementController;
use Afree\Inventory\Http\Controllers\StockController;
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
