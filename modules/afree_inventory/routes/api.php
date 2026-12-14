<?php

declare(strict_types=1);

use Afree\Inventory\Http\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_inventory',
        'status' => 'active',
    ],
]);

Route::middleware('auth:sanctum')->group(static function (): void {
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
});