<?php

declare(strict_types=1);

use Afree\Purchase\Http\PurchaseOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_purchase',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['order' => $uuid])
    ->group(static function (): void {
        Route::get('/orders', [PurchaseOrderController::class, 'index'])->middleware('can:purchase.order.read');
        Route::get('/orders/{order}', [PurchaseOrderController::class, 'show'])->middleware('can:purchase.order.read');
        Route::post('/orders', [PurchaseOrderController::class, 'store'])->middleware('can:purchase.order.create');
        Route::post('/orders/{order}/approve', [PurchaseOrderController::class, 'approve'])->middleware('can:purchase.order.approve');
        Route::post('/orders/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->middleware('can:purchase.order.cancel');
        Route::post('/orders/{order}/receipts', [PurchaseOrderController::class, 'receive'])->middleware('can:purchase.receipt.create');
    });
