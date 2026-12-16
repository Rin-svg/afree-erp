<?php

declare(strict_types=1);

use Afree\Billing\Http\BillingOrderController;
use Afree\Billing\Http\BillingReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_billing',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])->where(['order' => $uuid, 'line' => $uuid, 'receipt' => $uuid])->group(static function (): void {
    Route::get('/billing-orders', [BillingOrderController::class, 'index'])->middleware('can:billing.order.read');
    Route::post('/billing-orders', [BillingOrderController::class, 'store'])->middleware('can:billing.order.create');
    Route::get('/billing-orders/{order}', [BillingOrderController::class, 'show'])->middleware('can:billing.order.read');
    Route::patch('/billing-orders/{order}', [BillingOrderController::class, 'update'])->middleware('can:billing.order.update');
    Route::post('/billing-orders/{order}/submit', [BillingOrderController::class, 'submit'])->middleware('can:billing.order.submit');
    Route::post('/billing-orders/{order}/approve', [BillingOrderController::class, 'approve'])->middleware('can:billing.order.approve');
    Route::post('/billing-orders/{order}/reject', [BillingOrderController::class, 'reject'])->middleware('can:billing.order.approve');
    Route::post('/billing-orders/{order}/cancel', [BillingOrderController::class, 'cancel'])->middleware('can:billing.order.cancel');
    Route::post('/billing-orders/{order}/close', [BillingOrderController::class, 'close'])->middleware('can:billing.order.cancel');
    Route::post('/billing-orders/{order}/lines', [BillingOrderController::class, 'storeLine'])->middleware('can:billing.order.update');
    Route::patch('/billing-orders/{order}/lines/{line}', [BillingOrderController::class, 'updateLine'])->middleware('can:billing.order.update');
    Route::delete('/billing-orders/{order}/lines/{line}', [BillingOrderController::class, 'destroyLine'])->middleware('can:billing.order.update');
    Route::get('/billing-orders/{order}/receipts', [BillingReceiptController::class, 'indexForOrder'])->middleware('can:billing.receipt.read');
    Route::post('/billing-orders/{order}/receipts', [BillingReceiptController::class, 'store'])->middleware('can:billing.receipt.create');
    Route::get('/receipts/{receipt}', [BillingReceiptController::class, 'show'])->middleware('can:billing.receipt.read');
});
