<?php

declare(strict_types=1);

use Afree\Sales\Http\Web\DeliveryWebController;
use Afree\Sales\Http\Web\OrderWebController;
use Afree\Sales\Http\Web\QuoteWebController;
use Afree\Sales\Http\Web\SalesWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SalesWebController::class, 'index'])
    ->middleware('can:sales.quote.read')
    ->name('sales.web.index');

// Quotes (devis)
Route::get('/quotes', [QuoteWebController::class, 'index'])
    ->middleware('can:sales.quote.read')
    ->name('sales.quotes.index');
Route::get('/quotes/create', [QuoteWebController::class, 'create'])
    ->middleware('can:sales.quote.create')
    ->name('sales.quotes.create');
Route::post('/quotes', [QuoteWebController::class, 'store'])
    ->middleware('can:sales.quote.create')
    ->name('sales.quotes.store');
Route::get('/quotes/{quote}', [QuoteWebController::class, 'show'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.read')
    ->name('sales.quotes.show');
Route::get('/quotes/{quote}/edit', [QuoteWebController::class, 'edit'])
    ->whereUuid('quote')
    ->middleware(['can:sales.quote.read', 'can:sales.quote.update'])
    ->name('sales.quotes.edit');
Route::patch('/quotes/{quote}', [QuoteWebController::class, 'update'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.update')
    ->name('sales.quotes.update');
Route::post('/quotes/{quote}/lines', [QuoteWebController::class, 'storeLine'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.update')
    ->name('sales.quotes.lines.store');
Route::patch('/quotes/{quote}/lines/{line}', [QuoteWebController::class, 'updateLine'])
    ->whereUuid(['quote', 'line'])
    ->middleware('can:sales.quote.update')
    ->name('sales.quotes.lines.update');
Route::delete('/quotes/{quote}/lines/{line}', [QuoteWebController::class, 'destroyLine'])
    ->whereUuid(['quote', 'line'])
    ->middleware('can:sales.quote.update')
    ->name('sales.quotes.lines.destroy');
Route::post('/quotes/{quote}/send', [QuoteWebController::class, 'send'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.manage')
    ->name('sales.quotes.send');
Route::post('/quotes/{quote}/accept', [QuoteWebController::class, 'accept'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.manage')
    ->name('sales.quotes.accept');
Route::post('/quotes/{quote}/reject', [QuoteWebController::class, 'reject'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.manage')
    ->name('sales.quotes.reject');
Route::post('/quotes/{quote}/cancel', [QuoteWebController::class, 'cancel'])
    ->whereUuid('quote')
    ->middleware('can:sales.quote.manage')
    ->name('sales.quotes.cancel');
Route::post('/quotes/{quote}/convert', [QuoteWebController::class, 'convert'])
    ->whereUuid('quote')
    ->middleware('can:sales.order.create')
    ->name('sales.quotes.convert');

// Orders (commandes clients)
Route::get('/orders', [OrderWebController::class, 'index'])
    ->middleware('can:sales.order.read')
    ->name('sales.orders.index');
Route::get('/orders/create', [OrderWebController::class, 'create'])
    ->middleware('can:sales.order.create')
    ->name('sales.orders.create');
Route::post('/orders', [OrderWebController::class, 'store'])
    ->middleware('can:sales.order.create')
    ->name('sales.orders.store');
Route::get('/orders/{order}', [OrderWebController::class, 'show'])
    ->whereUuid('order')
    ->middleware('can:sales.order.read')
    ->name('sales.orders.show');
Route::get('/orders/{order}/edit', [OrderWebController::class, 'edit'])
    ->whereUuid('order')
    ->middleware(['can:sales.order.read', 'can:sales.order.update'])
    ->name('sales.orders.edit');
Route::patch('/orders/{order}', [OrderWebController::class, 'update'])
    ->whereUuid('order')
    ->middleware('can:sales.order.update')
    ->name('sales.orders.update');
Route::post('/orders/{order}/lines', [OrderWebController::class, 'storeLine'])
    ->whereUuid('order')
    ->middleware('can:sales.order.update')
    ->name('sales.orders.lines.store');
Route::patch('/orders/{order}/lines/{line}', [OrderWebController::class, 'updateLine'])
    ->whereUuid(['order', 'line'])
    ->middleware('can:sales.order.update')
    ->name('sales.orders.lines.update');
Route::delete('/orders/{order}/lines/{line}', [OrderWebController::class, 'destroyLine'])
    ->whereUuid(['order', 'line'])
    ->middleware('can:sales.order.update')
    ->name('sales.orders.lines.destroy');
Route::post('/orders/{order}/validate', [OrderWebController::class, 'validateOrder'])
    ->whereUuid('order')
    ->middleware('can:sales.order.confirm')
    ->name('sales.orders.validate');
Route::post('/orders/{order}/cancel', [OrderWebController::class, 'cancel'])
    ->whereUuid('order')
    ->middleware('can:sales.order.cancel')
    ->name('sales.orders.cancel');
Route::post('/orders/{order}/deliveries', [OrderWebController::class, 'storeDelivery'])
    ->whereUuid('order')
    ->middleware('can:sales.delivery.create')
    ->name('sales.orders.deliveries.store');

// Deliveries (bons de livraison)
Route::get('/deliveries/{delivery}', [DeliveryWebController::class, 'show'])
    ->whereUuid('delivery')
    ->middleware('can:sales.delivery.read')
    ->name('sales.deliveries.show');
