<?php

declare(strict_types=1);

use Afree\Base\Http\Middleware\SecurityHeaders;
use Afree\Org\Http\DepartmentController;
use Afree\Org\Http\SiteController;
use Illuminate\Support\Facades\Route;

Route::name('org.api.health')->get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_org',
        'status' => 'active',
    ],
]);

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa', SecurityHeaders::class])->group(static function (): void {
    Route::name('org.api.sites.index')->get('/sites', [SiteController::class, 'index'])->middleware('can:org.site.read');
    Route::name('org.api.sites.store')->post('/sites', [SiteController::class, 'store'])->middleware('can:org.site.manage');
    Route::name('org.api.sites.update')->patch('/sites/{siteId}', [SiteController::class, 'update'])->whereUuid('siteId')->middleware('can:org.site.manage');

    Route::name('org.api.departments.index')->get('/departments', [DepartmentController::class, 'index'])->middleware('can:org.department.read');
    Route::name('org.api.departments.store')->post('/departments', [DepartmentController::class, 'store'])->middleware('can:org.department.manage');
    Route::name('org.api.departments.update')->patch('/departments/{departmentId}', [DepartmentController::class, 'update'])->whereUuid('departmentId')->middleware('can:org.department.manage');

    if (file_exists(__DIR__.'/api_part_b.php')) {
        require __DIR__.'/api_part_b.php';
    }
});
