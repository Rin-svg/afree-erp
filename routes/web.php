<?php

declare(strict_types=1);

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\ModuleOverviewController;
use App\Http\Controllers\OrganizationSettingsController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\RoleAdministrationController;
use App\Http\Controllers\UserAdministrationController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/login/mfa', [MfaController::class, 'challenge'])->name('login.mfa');
    Route::post('/login/mfa', [MfaController::class, 'verifyChallenge'])
        ->middleware('throttle:mfa-challenge')
        ->name('login.mfa.verify');
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'sendResetLink'])
        ->middleware('throttle:10,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});

Route::middleware(['auth', 'afree.active', 'afree.organization', 'afree.mfa'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/account/profile', [AccountSettingsController::class, 'edit'])->name('account.profile');
    Route::patch('/account/profile', [AccountSettingsController::class, 'update'])->name('account.profile.update');
    Route::get('/account/profile/photo', [AccountSettingsController::class, 'photo'])->name('account.profile.photo');
    Route::get('/demo', [ModuleOverviewController::class, 'demo'])
        ->middleware('afree.module:afree_demo')
        ->name('modules.demo');
    Route::get('/demo/probes', [ModuleOverviewController::class, 'demoProbes'])
        ->middleware('afree.module:afree_demo')
        ->name('demo.probes');
    Route::get('/modules/catalog', [ModuleOverviewController::class, 'catalog'])
        ->middleware('afree.module:afree_catalog')
        ->name('modules.catalog');
    Route::get('/modules/partners', [ModuleOverviewController::class, 'partners'])
        ->middleware('afree.module:afree_partners')
        ->name('modules.partners');
    Route::get('/modules/inventory', [ModuleOverviewController::class, 'inventory'])
        ->middleware('afree.module:afree_inventory')
        ->name('modules.inventory');
    Route::get('/account/security', [MfaController::class, 'index'])->name('account.security');
    Route::post('/account/security/mfa/setup', [MfaController::class, 'startSetup'])->name('account.security.mfa.setup');
    Route::post('/account/security/mfa/enable', [MfaController::class, 'enable'])
        ->middleware('throttle:10,1')
        ->name('account.security.mfa.enable');
    Route::delete('/account/security/mfa', [MfaController::class, 'disable'])
        ->middleware('throttle:10,1')
        ->name('account.security.mfa.disable');
    Route::get('/account/api-tokens', [ApiTokenController::class, 'index'])->name('account.api-tokens');
    Route::post('/account/api-tokens', [ApiTokenController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('account.api-tokens.store');
    Route::delete('/account/api-tokens/{token}', [ApiTokenController::class, 'destroy'])
        ->whereNumber('token')
        ->middleware('throttle:10,1')
        ->name('account.api-tokens.destroy');
    Route::prefix('/admin')->group(function (): void {
        Route::get('/organization', [OrganizationSettingsController::class, 'edit'])
            ->middleware('can:base.organization.manage')
            ->name('admin.organization');
        Route::patch('/organization', [OrganizationSettingsController::class, 'update'])
            ->middleware('can:base.organization.manage')
            ->name('admin.organization.update');
        Route::get('/users', [UserAdministrationController::class, 'index'])
            ->middleware('can:base.users.manage')
            ->name('admin.users');
        Route::post('/users', [UserAdministrationController::class, 'store'])
            ->middleware(['can:base.users.manage', 'throttle:10,1'])
            ->name('admin.users.store');
        Route::patch('/users/{userId}', [UserAdministrationController::class, 'update'])
            ->middleware('can:base.users.manage')
            ->name('admin.users.update');
        Route::delete('/users/{userId}/mfa', [UserAdministrationController::class, 'resetMfa'])
            ->middleware(['can:base.users.manage', 'throttle:10,1'])
            ->name('admin.users.mfa.reset');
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
