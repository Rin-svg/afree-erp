<?php

declare(strict_types=1);

use Afree\Service\Http\Web\InterventionWebController;
use Illuminate\Support\Facades\Route;

Route::get('/interventions', [InterventionWebController::class, 'index'])
    ->middleware('can:service.intervention.read')
    ->name('service.interventions.index');
Route::get('/interventions/create', [InterventionWebController::class, 'create'])
    ->middleware('can:service.intervention.create')
    ->name('service.interventions.create');
Route::post('/interventions', [InterventionWebController::class, 'store'])
    ->middleware('can:service.intervention.create')
    ->name('service.interventions.store');
Route::get('/interventions/{intervention}/edit', [InterventionWebController::class, 'edit'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.update')
    ->name('service.interventions.edit');
Route::patch('/interventions/{intervention}', [InterventionWebController::class, 'update'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.update')
    ->name('service.interventions.update');
Route::get('/interventions/{intervention}', [InterventionWebController::class, 'show'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.read')
    ->name('service.interventions.show');
Route::post('/interventions/{intervention}/start', [InterventionWebController::class, 'start'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.start')
    ->name('service.interventions.start');
Route::post('/interventions/{intervention}/cancel', [InterventionWebController::class, 'cancel'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.cancel')
    ->name('service.interventions.cancel');
Route::post('/interventions/{intervention}/complete', [InterventionWebController::class, 'complete'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.complete')
    ->name('service.interventions.complete');
Route::post('/interventions/{intervention}/work-logs', [InterventionWebController::class, 'recordWork'])
    ->whereUuid('intervention')
    ->middleware('can:service.work_log.manage')
    ->name('service.interventions.work-logs.store');
Route::post('/interventions/{intervention}/materials', [InterventionWebController::class, 'recordMaterial'])
    ->whereUuid('intervention')
    ->middleware('can:service.material.manage')
    ->name('service.interventions.materials.store');
Route::post('/interventions/{intervention}/approve', [InterventionWebController::class, 'approve'])
    ->whereUuid('intervention')
    ->middleware('can:service.intervention.approve')
    ->name('service.interventions.approve');
