<?php

declare(strict_types=1);

use Afree\Sales\Http\Web\SalesWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SalesWebController::class, 'index'])
    ->middleware('can:sales.quote.read')
    ->name('sales.web.index');
