<?php

declare(strict_types=1);

use Afree\Reporting\Http\DashboardController;
use Afree\Reporting\Http\KpiController;
use Afree\Reporting\Http\NotificationRuleController;
use Afree\Reporting\Http\ReportController;
use Afree\Reporting\Http\WidgetController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_reporting',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['dashboard' => $uuid, 'widget' => $uuid, 'rule' => $uuid, 'code' => '[a-z][a-z0-9_]{1,63}'])
    ->group(static function (): void {
        // Indicateurs
        Route::get('/kpis', [KpiController::class, 'index'])->middleware('can:reporting.dashboard.read');

        // Rapports prédéfinis et exports
        Route::get('/reports', [ReportController::class, 'index'])->middleware('can:reporting.report.run');
        Route::post('/reports/{code}/run', [ReportController::class, 'run'])->middleware('can:reporting.report.run');
        Route::get('/reports/{code}/export', [ReportController::class, 'export'])->middleware('can:reporting.export.run');

        // Tableaux de bord
        Route::get('/dashboards', [DashboardController::class, 'index'])->middleware('can:reporting.dashboard.read');
        Route::post('/dashboards', [DashboardController::class, 'store'])->middleware('can:reporting.dashboard.manage');
        Route::get('/dashboards/{dashboard}', [DashboardController::class, 'show'])->middleware('can:reporting.dashboard.read');
        Route::patch('/dashboards/{dashboard}', [DashboardController::class, 'update'])->middleware('can:reporting.dashboard.manage');
        Route::delete('/dashboards/{dashboard}', [DashboardController::class, 'destroy'])->middleware('can:reporting.dashboard.manage');

        // Widgets d'un tableau de bord
        Route::post('/dashboards/{dashboard}/widgets', [WidgetController::class, 'store'])->middleware('can:reporting.dashboard.manage');
        Route::patch('/dashboards/{dashboard}/widgets/{widget}', [WidgetController::class, 'update'])->middleware('can:reporting.dashboard.manage');
        Route::delete('/dashboards/{dashboard}/widgets/{widget}', [WidgetController::class, 'destroy'])->middleware('can:reporting.dashboard.manage');

        // Règles de notification
        Route::get('/notification-rules', [NotificationRuleController::class, 'index'])->middleware('can:reporting.rule.manage');
        Route::post('/notification-rules', [NotificationRuleController::class, 'store'])->middleware('can:reporting.rule.manage');
        Route::get('/notification-rules/{rule}', [NotificationRuleController::class, 'show'])->middleware('can:reporting.rule.manage');
        Route::patch('/notification-rules/{rule}', [NotificationRuleController::class, 'update'])->middleware('can:reporting.rule.manage');
        Route::delete('/notification-rules/{rule}', [NotificationRuleController::class, 'destroy'])->middleware('can:reporting.rule.manage');
    });
