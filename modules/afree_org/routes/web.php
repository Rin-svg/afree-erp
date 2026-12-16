<?php

declare(strict_types=1);

use Afree\Base\Http\Middleware\SecurityHeaders;
use Afree\Org\Http\Web\AccountWebController;
use Afree\Org\Http\Web\DepartmentWebController;
use Afree\Org\Http\Web\OrgHomeWebController;
use Afree\Org\Http\Web\ProfileWebController;
use Afree\Org\Http\Web\SiteWebController;
use Afree\Org\Http\Web\TeamWebController;
use Illuminate\Support\Facades\Route;

Route::middleware([SecurityHeaders::class])->group(static function (): void {
    Route::get('/', OrgHomeWebController::class)->name('org.index');

    Route::get('/profile', [ProfileWebController::class, 'edit'])
        ->middleware('can:org.profile.manage')
        ->name('org.profile.edit');
    Route::put('/profile', [ProfileWebController::class, 'update'])
        ->middleware('can:org.profile.manage')
        ->name('org.profile.update');

    Route::get('/sites', [SiteWebController::class, 'index'])
        ->middleware('can:org.site.read')
        ->name('org.sites.index');
    Route::get('/sites/create', [SiteWebController::class, 'create'])
        ->middleware('can:org.site.manage')
        ->name('org.sites.create');
    Route::post('/sites', [SiteWebController::class, 'store'])
        ->middleware('can:org.site.manage')
        ->name('org.sites.store');
    Route::get('/sites/{site}/edit', [SiteWebController::class, 'edit'])
        ->whereUuid('site')
        ->middleware(['can:org.site.read', 'can:org.site.manage'])
        ->name('org.sites.edit');
    Route::patch('/sites/{site}', [SiteWebController::class, 'update'])
        ->whereUuid('site')
        ->middleware('can:org.site.manage')
        ->name('org.sites.update');

    Route::get('/departments', [DepartmentWebController::class, 'index'])
        ->middleware('can:org.department.read')
        ->name('org.departments.index');
    Route::get('/departments/create', [DepartmentWebController::class, 'create'])
        ->middleware('can:org.department.manage')
        ->name('org.departments.create');
    Route::post('/departments', [DepartmentWebController::class, 'store'])
        ->middleware('can:org.department.manage')
        ->name('org.departments.store');
    Route::get('/departments/{department}/edit', [DepartmentWebController::class, 'edit'])
        ->whereUuid('department')
        ->middleware(['can:org.department.read', 'can:org.department.manage'])
        ->name('org.departments.edit');
    Route::patch('/departments/{department}', [DepartmentWebController::class, 'update'])
        ->whereUuid('department')
        ->middleware('can:org.department.manage')
        ->name('org.departments.update');

    Route::get('/teams', [TeamWebController::class, 'index'])
        ->middleware('can:org.team.read')
        ->name('org.teams.index');
    Route::get('/teams/create', [TeamWebController::class, 'create'])
        ->middleware('can:org.team.manage')
        ->name('org.teams.create');
    Route::post('/teams', [TeamWebController::class, 'store'])
        ->middleware('can:org.team.manage')
        ->name('org.teams.store');
    Route::get('/teams/{team}', [TeamWebController::class, 'show'])
        ->whereUuid('team')
        ->middleware('can:org.team.read')
        ->name('org.teams.show');
    Route::get('/teams/{team}/edit', [TeamWebController::class, 'edit'])
        ->whereUuid('team')
        ->middleware(['can:org.team.read', 'can:org.team.manage'])
        ->name('org.teams.edit');
    Route::patch('/teams/{team}', [TeamWebController::class, 'update'])
        ->whereUuid('team')
        ->middleware('can:org.team.manage')
        ->name('org.teams.update');
    Route::post('/teams/{team}/members', [TeamWebController::class, 'addMember'])
        ->whereUuid('team')
        ->middleware('can:org.team.manage')
        ->name('org.teams.members.store');
    Route::delete('/teams/{team}/members/{member}', [TeamWebController::class, 'removeMember'])
        ->whereUuid('team')
        ->whereUuid('member')
        ->middleware('can:org.team.manage')
        ->name('org.teams.members.destroy');

    Route::get('/accounts', [AccountWebController::class, 'index'])
        ->middleware('can:org.account.manage')
        ->name('org.accounts.index');
    Route::get('/accounts/create', [AccountWebController::class, 'create'])
        ->middleware('can:org.account.manage')
        ->name('org.accounts.create');
    Route::post('/accounts', [AccountWebController::class, 'store'])
        ->middleware('can:org.account.manage')
        ->name('org.accounts.store');
    Route::get('/accounts/{user}/edit', [AccountWebController::class, 'edit'])
        ->whereUuid('user')
        ->middleware('can:org.account.manage')
        ->name('org.accounts.edit');
    Route::patch('/accounts/{user}', [AccountWebController::class, 'update'])
        ->whereUuid('user')
        ->middleware('can:org.account.manage')
        ->name('org.accounts.update');
    Route::delete('/accounts/{user}/mfa', [AccountWebController::class, 'resetMfa'])
        ->whereUuid('user')
        ->middleware('can:org.account.manage')
        ->name('org.accounts.mfa.reset');
});
