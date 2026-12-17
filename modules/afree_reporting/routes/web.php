<?php

declare(strict_types=1);

use Afree\Reporting\Http\Web\ReportingWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReportingWebController::class, 'index'])
    ->middleware('can:reporting.dashboard.read')
    ->name('reporting.index');

Route::get('/reports/{code}', [ReportingWebController::class, 'report'])
    ->where('code', '[a-z][a-z0-9_]{1,63}')
    ->middleware('can:reporting.report.run')
    ->name('reporting.reports.show');

Route::get('/reports/{code}/export', [ReportingWebController::class, 'export'])
    ->where('code', '[a-z][a-z0-9_]{1,63}')
    ->middleware('can:reporting.export.run')
    ->name('reporting.reports.export');
