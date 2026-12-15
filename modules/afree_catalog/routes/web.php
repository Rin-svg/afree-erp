<?php

declare(strict_types=1);

use Afree\Catalog\Http\Web\CatalogProductWebController;
use Afree\Catalog\Http\Web\CatalogSetupWebController;
use Afree\Catalog\Http\Web\CatalogToolsWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogProductWebController::class, 'index'])->middleware('can:catalog.product.read')->name('catalog.products.index');
Route::get('/products/create', [CatalogProductWebController::class, 'create'])->middleware('can:catalog.product.create')->name('catalog.products.create');
Route::post('/products', [CatalogProductWebController::class, 'store'])->middleware('can:catalog.product.create')->name('catalog.products.store');
Route::get('/products/{product}', [CatalogProductWebController::class, 'show'])->whereUuid('product')->middleware('can:catalog.product.read')->name('catalog.products.show');
Route::get('/products/{product}/edit', [CatalogProductWebController::class, 'edit'])->whereUuid('product')->middleware('can:catalog.product.update')->name('catalog.products.edit');
Route::patch('/products/{product}', [CatalogProductWebController::class, 'update'])->whereUuid('product')->middleware('can:catalog.product.update')->name('catalog.products.update');
Route::post('/products/{product}/archive', [CatalogProductWebController::class, 'archive'])->whereUuid('product')->middleware('can:catalog.product.archive')->name('catalog.products.archive');

Route::get('/import', [CatalogToolsWebController::class, 'importForm'])->middleware('can:catalog.product.import')->name('catalog.import');
Route::post('/import', [CatalogToolsWebController::class, 'import'])->middleware('can:catalog.product.import')->name('catalog.import.store');
Route::get('/compare', [CatalogToolsWebController::class, 'compare'])->middleware('can:catalog.product.read')->name('catalog.compare');

Route::get('/categories', [CatalogSetupWebController::class, 'categories'])->middleware('can:catalog.product.read')->name('catalog.categories');
Route::post('/categories', [CatalogSetupWebController::class, 'storeCategory'])->middleware('can:catalog.category.manage')->name('catalog.categories.store');

Route::get('/pricing', [CatalogSetupWebController::class, 'pricing'])->middleware('can:catalog.product.read')->name('catalog.pricing');
Route::post('/pricing/price-lists', [CatalogSetupWebController::class, 'storePriceList'])->middleware('can:catalog.price.update')->name('catalog.pricing.price-lists.store');
Route::post('/pricing/price-lists/{priceList}/items', [CatalogSetupWebController::class, 'storePriceListItem'])->whereUuid('priceList')->middleware('can:catalog.price.update')->name('catalog.pricing.items.store');
Route::post('/pricing/promotions', [CatalogSetupWebController::class, 'storePromotion'])->middleware('can:catalog.price.update')->name('catalog.pricing.promotions.store');
Route::post('/pricing/promotions/{promotion}/stop', [CatalogSetupWebController::class, 'stopPromotion'])->whereUuid('promotion')->middleware('can:catalog.price.update')->name('catalog.pricing.promotions.stop');

Route::get('/settings', [CatalogSetupWebController::class, 'settings'])->middleware('can:catalog.product.read')->name('catalog.settings');
Route::post('/settings/units', [CatalogSetupWebController::class, 'storeUnit'])->middleware('can:catalog.taxrate.manage')->name('catalog.settings.units.store');
Route::post('/settings/tax-rates', [CatalogSetupWebController::class, 'storeTaxRate'])->middleware('can:catalog.taxrate.manage')->name('catalog.settings.tax-rates.store');
Route::post('/settings/defaults', [CatalogSetupWebController::class, 'installDefaults'])->middleware('can:catalog.taxrate.manage')->name('catalog.settings.defaults');
