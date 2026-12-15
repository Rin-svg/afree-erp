<?php

declare(strict_types=1);

use Afree\Inventory\Http\ReservationPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReservationPageController::class, 'index'])
    ->middleware('can:inventory.stock.read')
    ->name('inventory.web.reservations');

Route::post('/reservations/{reservation}/release', [ReservationPageController::class, 'release'])
    ->whereUuid('reservation')
    ->middleware('can:inventory.reservation.manage')
    ->name('inventory.web.reservations.release');
