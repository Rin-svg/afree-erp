<?php

declare(strict_types=1);

use Afree\Purchase\Http\Web\PurchaseOrderWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PurchaseOrderWebController::class, 'index'])
    ->middleware('can:purchase.order.read')
    ->name('purchase.index');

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
Route::get('/orders/{order}/edit', [PurchaseOrderWebController::class, 'edit'])
    ->whereUuid('order')
    ->middleware(['can:purchase.order.read', 'can:purchase.order.update'])
    ->name('purchase.orders.edit');
Route::patch('/orders/{order}', [PurchaseOrderWebController::class, 'update'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.update')
    ->name('purchase.orders.update');

Route::post('/orders/{order}/submit', [PurchaseOrderWebController::class, 'submit'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.submit')
    ->name('purchase.orders.submit');
Route::post('/orders/{order}/approve', [PurchaseOrderWebController::class, 'approve'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.approve')
    ->name('purchase.orders.approve');
Route::post('/orders/{order}/reject', [PurchaseOrderWebController::class, 'reject'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.approve')
    ->name('purchase.orders.reject');
Route::post('/orders/{order}/cancel', [PurchaseOrderWebController::class, 'cancel'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.cancel')
    ->name('purchase.orders.cancel');
Route::post('/orders/{order}/close', [PurchaseOrderWebController::class, 'close'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.cancel')
    ->name('purchase.orders.close');

Route::post('/orders/{order}/lines', [PurchaseOrderWebController::class, 'storeLine'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.update')
    ->name('purchase.orders.lines.store');
Route::patch('/orders/{order}/lines/{line}', [PurchaseOrderWebController::class, 'updateLine'])
    ->whereUuid(['order', 'line'])
    ->middleware('can:purchase.order.update')
    ->name('purchase.orders.lines.update');
Route::delete('/orders/{order}/lines/{line}', [PurchaseOrderWebController::class, 'destroyLine'])
    ->whereUuid(['order', 'line'])
    ->middleware('can:purchase.order.update')
    ->name('purchase.orders.lines.destroy');

Route::post('/orders/{order}/receipts', [PurchaseOrderWebController::class, 'storeReceipt'])
    ->whereUuid('order')
    ->middleware('can:purchase.order.cancel')
    ->name('purchase.orders.receipts.store');
