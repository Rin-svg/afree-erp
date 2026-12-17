<?php

declare(strict_types=1);

use Afree\Purchase\Http\Web\PurchaseOrderWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PurchaseOrderWebController::class, 'index'])
    ->middleware('can:purchase.order.read')
    ->name('purchase.orders.index');

Route::get('/orders/create', [PurchaseOrderWebController::class, 'create'])
    ->middleware('can:purchase.order.create')
    ->name('purchase.orders.create');
Route::post('/orders', [PurchaseOrderWebController::class, 'store'])
    ->middleware('can:purchase.order.create')
    ->name('purchase.orders.store');

Route::get('/orders/{order}', [PurchaseOrderWebController::class, 'show'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.read')
    ->name('purchase.orders.show');

Route::post('/orders/{order}/approve', [PurchaseOrderWebController::class, 'approve'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.approve')
    ->name('purchase.orders.approve');
Route::post('/orders/{order}/cancel', [PurchaseOrderWebController::class, 'cancel'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.cancel')
    ->name('purchase.orders.cancel');
Route::post('/orders/{order}/receipts', [PurchaseOrderWebController::class, 'receive'])
    ->whereUuid('order')
    ->middleware('can:purchase.receipt.create')
    ->name('purchase.orders.receipts.store');
