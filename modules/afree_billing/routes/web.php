<?php

declare(strict_types=1);

use Afree\Billing\Http\Web\BillingOrderWebController;
use Afree\Billing\Http\Web\BillingInvoiceWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BillingOrderWebController::class, 'index'])
    ->middleware('can:billing.order.read')
    ->name('billing.index');

Route::get('/orders/create', [BillingOrderWebController::class, 'create'])
    ->middleware('can:billing.order.create')
    ->name('billing.orders.create');
Route::post('/orders', [BillingOrderWebController::class, 'store'])
    ->middleware('can:billing.order.create')
    ->name('billing.orders.store');
Route::get('/orders/{order}', [BillingOrderWebController::class, 'show'])
    ->whereUuid('order')
    ->middleware('can:billing.order.read')
    ->name('billing.orders.show');
Route::get('/orders/{order}/edit', [BillingOrderWebController::class, 'edit'])
    ->whereUuid('order')
    ->middleware(['can:billing.order.read', 'can:billing.order.update'])
    ->name('billing.orders.edit');
Route::patch('/orders/{order}', [BillingOrderWebController::class, 'update'])
    ->whereUuid('order')
    ->middleware('can:billing.order.update')
    ->name('billing.orders.update');

Route::post('/orders/{order}/submit', [BillingOrderWebController::class, 'submit'])
    ->whereUuid('order')
    ->middleware('can:billing.order.submit')
    ->name('billing.orders.submit');
Route::post('/orders/{order}/approve', [BillingOrderWebController::class, 'approve'])
    ->whereUuid('order')
    ->middleware('can:billing.order.approve')
    ->name('billing.orders.approve');
Route::post('/orders/{order}/reject', [BillingOrderWebController::class, 'reject'])
    ->whereUuid('order')
    ->middleware('can:billing.order.approve')
    ->name('billing.orders.reject');
Route::post('/orders/{order}/cancel', [BillingOrderWebController::class, 'cancel'])
    ->whereUuid('order')
    ->middleware('can:billing.order.cancel')
    ->name('billing.orders.cancel');
Route::post('/orders/{order}/close', [BillingOrderWebController::class, 'close'])
    ->whereUuid('order')
    ->middleware('can:billing.order.cancel')
    ->name('billing.orders.close');

Route::post('/orders/{order}/lines', [BillingOrderWebController::class, 'storeLine'])
    ->whereUuid('order')
    ->middleware('can:billing.order.update')
    ->name('billing.orders.lines.store');
Route::patch('/orders/{order}/lines/{line}', [BillingOrderWebController::class, 'updateLine'])
    ->whereUuid(['order', 'line'])
    ->middleware('can:billing.order.update')
    ->name('billing.orders.lines.update');
Route::delete('/orders/{order}/lines/{line}', [BillingOrderWebController::class, 'destroyLine'])
    ->whereUuid(['order', 'line'])
    ->middleware('can:billing.order.update')
    ->name('billing.orders.lines.destroy');

Route::post('/orders/{order}/receipts', [BillingOrderWebController::class, 'storeReceipt'])
    ->whereUuid('order')
    ->middleware('can:billing.receipt.create')
    ->name('billing.orders.receipts.store');

Route::get('/invoices', [BillingInvoiceWebController::class, 'index'])
    ->middleware('can:billing.invoice.read')
    ->name('billing.invoices.index');
Route::get('/invoices/create', [BillingInvoiceWebController::class, 'create'])
    ->middleware('can:billing.invoice.create')
    ->name('billing.invoices.create');
Route::post('/invoices', [BillingInvoiceWebController::class, 'store'])
    ->middleware('can:billing.invoice.create')
    ->name('billing.invoices.store');
Route::get('/invoices/{invoice}', [BillingInvoiceWebController::class, 'show'])
    ->whereUuid('invoice')
    ->middleware('can:billing.invoice.read')
    ->name('billing.invoices.show');
Route::post('/invoices/{invoice}/validate', [BillingInvoiceWebController::class, 'validateInvoice'])
    ->whereUuid('invoice')
    ->middleware('can:billing.invoice.validate')
    ->name('billing.invoices.validate');
Route::post('/invoices/{invoice}/payments', [BillingInvoiceWebController::class, 'storePayment'])
    ->whereUuid('invoice')
    ->middleware('can:billing.payment.create')
    ->name('billing.invoices.payments.store');
