<?php

declare(strict_types=1);

use Afree\Reporting\Http\Web\ReportingWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReportingWebController::class, 'index'])
    ->middleware('can:reporting.dashboard.read')
    ->name('reporting.index');
