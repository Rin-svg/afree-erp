<?php

declare(strict_types=1);

use Afree\Partners\Http\Web\AddressWebController;
use Afree\Partners\Http\Web\ContactWebController;
use Afree\Partners\Http\Web\PartnerImportWebController;
use Afree\Partners\Http\Web\PartnerWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PartnerWebController::class, 'index'])
    ->middleware('can:partners.partner.read')
    ->name('partners.index');

Route::get('/create', [PartnerWebController::class, 'create'])
    ->middleware('can:partners.partner.create')
    ->name('partners.create');
Route::post('/', [PartnerWebController::class, 'store'])
    ->middleware('can:partners.partner.create')
    ->name('partners.store');

Route::get('/import', [PartnerImportWebController::class, 'index'])
    ->middleware('can:partners.partner.import')
    ->name('partners.import');
Route::post('/import', [PartnerImportWebController::class, 'store'])
    ->middleware('can:partners.partner.import')
    ->name('partners.import.store');

Route::get('/{partner}', [PartnerWebController::class, 'show'])
    ->whereUuid('partner')
    ->middleware('can:partners.partner.read')
    ->name('partners.show');
Route::get('/{partner}/edit', [PartnerWebController::class, 'edit'])
    ->whereUuid('partner')
    ->middleware(['can:partners.partner.read', 'can:partners.partner.update'])
    ->name('partners.edit');
Route::patch('/{partner}', [PartnerWebController::class, 'update'])
    ->whereUuid('partner')
    ->middleware('can:partners.partner.update')
    ->name('partners.update');
Route::post('/{partner}/archive', [PartnerWebController::class, 'archive'])
    ->whereUuid('partner')
    ->middleware('can:partners.partner.archive')
    ->name('partners.archive');

Route::post('/{partner}/contacts', [ContactWebController::class, 'store'])
    ->whereUuid('partner')
    ->middleware('can:partners.contact.manage')
    ->name('partners.contacts.store');
Route::get('/{partner}/contacts/{contact}/edit', [ContactWebController::class, 'edit'])
    ->whereUuid('partner')
    ->whereUuid('contact')
    ->middleware(['can:partners.partner.read', 'can:partners.contact.manage'])
    ->name('partners.contacts.edit');
Route::patch('/{partner}/contacts/{contact}', [ContactWebController::class, 'update'])
    ->whereUuid('partner')
    ->whereUuid('contact')
    ->middleware('can:partners.contact.manage')
    ->name('partners.contacts.update');
Route::delete('/{partner}/contacts/{contact}', [ContactWebController::class, 'destroy'])
    ->whereUuid('partner')
    ->whereUuid('contact')
    ->middleware('can:partners.contact.manage')
    ->name('partners.contacts.destroy');

Route::post('/{partner}/addresses', [AddressWebController::class, 'store'])
    ->whereUuid('partner')
    ->middleware('can:partners.address.manage')
    ->name('partners.addresses.store');
Route::get('/{partner}/addresses/{address}/edit', [AddressWebController::class, 'edit'])
    ->whereUuid('partner')
    ->whereUuid('address')
    ->middleware(['can:partners.partner.read', 'can:partners.address.manage'])
    ->name('partners.addresses.edit');
Route::patch('/{partner}/addresses/{address}', [AddressWebController::class, 'update'])
    ->whereUuid('partner')
    ->whereUuid('address')
    ->middleware('can:partners.address.manage')
    ->name('partners.addresses.update');
Route::delete('/{partner}/addresses/{address}', [AddressWebController::class, 'destroy'])
    ->whereUuid('partner')
    ->whereUuid('address')
    ->middleware('can:partners.address.manage')
    ->name('partners.addresses.destroy');
