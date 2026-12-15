<?php

declare(strict_types=1);

use Afree\Purchase\Http\PurchaseOrderController;
use Afree\Purchase\Http\PurchaseReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_purchase',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])->where(['order' => $uuid, 'line' => $uuid, 'receipt' => $uuid])->group(static function (): void {
    // Purchase orders
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->middleware('can:purchase.order.read');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->middleware('can:purchase.order.create');
    Route::get('/purchase-orders/{order}', [PurchaseOrderController::class, 'show'])->middleware('can:purchase.order.read');
    Route::patch('/purchase-orders/{order}', [PurchaseOrderController::class, 'update'])->middleware('can:purchase.order.update');
    Route::post('/purchase-orders/{order}/submit', [PurchaseOrderController::class, 'submit'])->middleware('can:purchase.order.submit');
    Route::post('/purchase-orders/{order}/approve', [PurchaseOrderController::class, 'approve'])->middleware('can:purchase.order.approve');
    Route::post('/purchase-orders/{order}/reject', [PurchaseOrderController::class, 'reject'])->middleware('can:purchase.order.approve');
    Route::post('/purchase-orders/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->middleware('can:purchase.order.cancel');
    Route::post('/purchase-orders/{order}/close', [PurchaseOrderController::class, 'close'])->middleware('can:purchase.order.cancel');

    // Lines of a draft order
    Route::post('/purchase-orders/{order}/lines', [PurchaseOrderController::class, 'storeLine'])->middleware('can:purchase.order.update');
    Route::patch('/purchase-orders/{order}/lines/{line}', [PurchaseOrderController::class, 'updateLine'])->middleware('can:purchase.order.update');
    Route::delete('/purchase-orders/{order}/lines/{line}', [PurchaseOrderController::class, 'destroyLine'])->middleware('can:purchase.order.update');

    // Goods receipts
    Route::get('/purchase-orders/{order}/receipts', [PurchaseReceiptController::class, 'indexForOrder'])->middleware('can:purchase.receipt.read');
    Route::post('/purchase-orders/{order}/receipts', [PurchaseReceiptController::class, 'store'])->middleware('can:purchase.receipt.create');
    Route::get('/receipts/{receipt}', [PurchaseReceiptController::class, 'show'])->middleware('can:purchase.receipt.read');
});
