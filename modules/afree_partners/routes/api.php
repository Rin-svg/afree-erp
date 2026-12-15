<?php

declare(strict_types=1);

use Afree\Partners\Http\AddressController;
use Afree\Partners\Http\ContactController;
use Afree\Partners\Http\PartnerController;
use Afree\Partners\Http\PartnerImportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_partners',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])->where(['partner' => $uuid, 'contact' => $uuid, 'address' => $uuid])->group(static function (): void {
    // Partners
    Route::get('/', [PartnerController::class, 'index'])->middleware('can:partners.partner.read');
    Route::post('/', [PartnerController::class, 'store'])->middleware('can:partners.partner.create');
    Route::post('/import', [PartnerImportController::class, 'store'])->middleware('can:partners.partner.import');
    Route::get('/{partner}', [PartnerController::class, 'show'])->middleware('can:partners.partner.read');
    Route::patch('/{partner}', [PartnerController::class, 'update'])->middleware('can:partners.partner.update');
    Route::post('/{partner}/archive', [PartnerController::class, 'archive'])->middleware('can:partners.partner.archive');

    // Contacts of a partner
    Route::get('/{partner}/contacts', [ContactController::class, 'index'])->middleware('can:partners.contact.read');
    Route::get('/{partner}/contacts/{contact}', [ContactController::class, 'show'])->middleware('can:partners.contact.read');
    Route::post('/{partner}/contacts', [ContactController::class, 'store'])->middleware('can:partners.contact.manage');
    Route::patch('/{partner}/contacts/{contact}', [ContactController::class, 'update'])->middleware('can:partners.contact.manage');
    Route::delete('/{partner}/contacts/{contact}', [ContactController::class, 'destroy'])->middleware('can:partners.contact.manage');

    // Addresses of a partner
    Route::get('/{partner}/addresses', [AddressController::class, 'index'])->middleware('can:partners.address.read');
    Route::get('/{partner}/addresses/{address}', [AddressController::class, 'show'])->middleware('can:partners.address.read');
    Route::post('/{partner}/addresses', [AddressController::class, 'store'])->middleware('can:partners.address.manage');
    Route::patch('/{partner}/addresses/{address}', [AddressController::class, 'update'])->middleware('can:partners.address.manage');
    Route::delete('/{partner}/addresses/{address}', [AddressController::class, 'destroy'])->middleware('can:partners.address.manage');
});
