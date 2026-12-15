<?php

declare(strict_types=1);

use Afree\Hr\Http\Web\HrWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HrWebController::class, 'index'])
    ->middleware('can:hr.employee.read')
    ->name('hr.index');

Route::get('/employees/{employee}', [HrWebController::class, 'show'])
    ->whereUuid('employee')
    ->middleware('can:hr.employee.read')
    ->name('hr.employees.show');
