<?php

declare(strict_types=1);

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoleAdministrationController;
use App\Http\Controllers\UserAdministrationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware(['auth', 'afree.active', 'afree.organization'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/account/api-tokens', [ApiTokenController::class, 'index'])->name('account.api-tokens');
    Route::post('/account/api-tokens', [ApiTokenController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('account.api-tokens.store');
    Route::delete('/account/api-tokens/{token}', [ApiTokenController::class, 'destroy'])
        ->whereNumber('token')
        ->middleware('throttle:10,1')
        ->name('account.api-tokens.destroy');
    Route::prefix('/admin')->group(function (): void {
        Route::get('/users', [UserAdministrationController::class, 'index'])
            ->middleware('can:base.users.manage')
            ->name('admin.users');
        Route::post('/users', [UserAdministrationController::class, 'store'])
            ->middleware(['can:base.users.manage', 'throttle:10,1'])
            ->name('admin.users.store');
        Route::patch('/users/{userId}', [UserAdministrationController::class, 'update'])
            ->middleware('can:base.users.manage')
            ->name('admin.users.update');
        Route::get('/roles', [RoleAdministrationController::class, 'index'])
            ->middleware('can:base.roles.manage')
            ->name('admin.roles');
        Route::post('/roles', [RoleAdministrationController::class, 'store'])
            ->middleware(['can:base.roles.manage', 'throttle:10,1'])
            ->name('admin.roles.store');
        Route::patch('/roles/{roleId}', [RoleAdministrationController::class, 'update'])
            ->middleware('can:base.roles.manage')
            ->name('admin.roles.update');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
