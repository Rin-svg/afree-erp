<?php

declare(strict_types=1);

use Afree\Catalog\Http\CategoryController;
use Afree\Catalog\Http\PricingController;
use Afree\Catalog\Http\ProductController;
use Afree\Catalog\Http\ProductToolsController;
use Afree\Catalog\Http\ReferenceController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_catalog',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['product' => $uuid, 'category' => $uuid, 'priceList' => $uuid, 'promotion' => $uuid])
    ->group(static function (): void {
        Route::get('/products', [ProductController::class, 'index'])->middleware('can:catalog.product.read');
        Route::post('/products', [ProductController::class, 'store'])->middleware('can:catalog.product.create');
        Route::get('/products/compare', [ProductToolsController::class, 'compare'])->middleware('can:catalog.product.read');
        Route::post('/products/import', [ProductToolsController::class, 'import'])->middleware('can:catalog.product.import');
        Route::get('/products/{product}', [ProductController::class, 'show'])->middleware('can:catalog.product.read');
        Route::patch('/products/{product}', [ProductController::class, 'update'])->middleware('can:catalog.product.update');
        Route::post('/products/{product}/archive', [ProductController::class, 'archive'])->middleware('can:catalog.product.archive');
        Route::get('/products/{product}/price', [ProductToolsController::class, 'price'])->middleware('can:catalog.product.read');
        Route::get('/products/{product}/history', [ProductToolsController::class, 'history'])->middleware('can:catalog.history.read');

        Route::get('/categories', [CategoryController::class, 'index'])->middleware('can:catalog.product.read');
        Route::post('/categories', [CategoryController::class, 'store'])->middleware('can:catalog.category.manage');
        Route::patch('/categories/{category}', [CategoryController::class, 'update'])->middleware('can:catalog.category.manage');

        Route::get('/units', [ReferenceController::class, 'units'])->middleware('can:catalog.product.read');
        Route::post('/units', [ReferenceController::class, 'storeUnit'])->middleware('can:catalog.taxrate.manage');
        Route::get('/tax-rates', [ReferenceController::class, 'taxRates'])->middleware('can:catalog.product.read');
        Route::post('/tax-rates', [ReferenceController::class, 'storeTaxRate'])->middleware('can:catalog.taxrate.manage');
        Route::post('/setup/defaults', [ReferenceController::class, 'installDefaults'])->middleware('can:catalog.taxrate.manage');

        Route::get('/price-lists', [PricingController::class, 'priceLists'])->middleware('can:catalog.product.read');
        Route::post('/price-lists', [PricingController::class, 'storePriceList'])->middleware('can:catalog.price.update');
        Route::get('/price-lists/{priceList}', [PricingController::class, 'showPriceList'])->middleware('can:catalog.product.read');
        Route::put('/price-lists/{priceList}/items', [PricingController::class, 'setPriceListItem'])->middleware('can:catalog.price.update');

        Route::get('/promotions', [PricingController::class, 'promotions'])->middleware('can:catalog.product.read');
        Route::post('/promotions', [PricingController::class, 'storePromotion'])->middleware('can:catalog.price.update');
        Route::post('/promotions/{promotion}/stop', [PricingController::class, 'stopPromotion'])->middleware('can:catalog.price.update');
    });
