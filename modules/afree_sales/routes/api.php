<?php

declare(strict_types=1);

use Afree\Sales\Http\DeliveryController;
use Afree\Sales\Http\OrderController;
use Afree\Sales\Http\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_sales',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['quote' => $uuid, 'order' => $uuid, 'line' => $uuid, 'delivery' => $uuid])
    ->group(static function (): void {
        Route::get('/quotes', [QuoteController::class, 'index'])->middleware('can:sales.quote.read');
        Route::post('/quotes', [QuoteController::class, 'store'])->middleware('can:sales.quote.create');
        Route::get('/quotes/{quote}', [QuoteController::class, 'show'])->middleware('can:sales.quote.read');
        Route::patch('/quotes/{quote}', [QuoteController::class, 'update'])->middleware('can:sales.quote.update');
        Route::post('/quotes/{quote}/lines', [QuoteController::class, 'storeLine'])->middleware('can:sales.quote.update');
        Route::patch('/quotes/{quote}/lines/{line}', [QuoteController::class, 'updateLine'])->middleware('can:sales.quote.update');
        Route::delete('/quotes/{quote}/lines/{line}', [QuoteController::class, 'destroyLine'])->middleware('can:sales.quote.update');
        Route::post('/quotes/{quote}/send', [QuoteController::class, 'send'])->middleware('can:sales.quote.manage');
        Route::post('/quotes/{quote}/accept', [QuoteController::class, 'accept'])->middleware('can:sales.quote.manage');
        Route::post('/quotes/{quote}/reject', [QuoteController::class, 'reject'])->middleware('can:sales.quote.manage');
        Route::post('/quotes/{quote}/cancel', [QuoteController::class, 'cancel'])->middleware('can:sales.quote.manage');
        Route::post('/quotes/{quote}/convert', [QuoteController::class, 'convert'])->middleware('can:sales.order.create');

        Route::get('/orders', [OrderController::class, 'index'])->middleware('can:sales.order.read');
        Route::post('/orders', [OrderController::class, 'store'])->middleware('can:sales.order.create');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('can:sales.order.read');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->middleware('can:sales.order.update');
        Route::post('/orders/{order}/lines', [OrderController::class, 'storeLine'])->middleware('can:sales.order.update');
        Route::patch('/orders/{order}/lines/{line}', [OrderController::class, 'updateLine'])->middleware('can:sales.order.update');
        Route::delete('/orders/{order}/lines/{line}', [OrderController::class, 'destroyLine'])->middleware('can:sales.order.update');
        Route::post('/orders/{order}/validate', [OrderController::class, 'validateOrder'])->middleware('can:sales.order.confirm');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('can:sales.order.cancel');
        Route::post('/orders/{order}/deliveries', [DeliveryController::class, 'store'])->middleware('can:sales.delivery.create');
        Route::get('/orders/{order}/deliveries', [DeliveryController::class, 'index'])->middleware('can:sales.delivery.read');

        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->middleware('can:sales.delivery.read');
    });
