<?php

declare(strict_types=1);

use Afree\Crm\Http\ActivityController;
use Afree\Crm\Http\LeadController;
use Afree\Crm\Http\OpportunityController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_crm',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])->where(['lead' => $uuid, 'opportunity' => $uuid, 'activity' => $uuid])->group(static function (): void {
    // Leads
    Route::get('/leads', [LeadController::class, 'index'])->middleware('can:crm.lead.read');
    Route::post('/leads', [LeadController::class, 'store'])->middleware('can:crm.lead.create');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->middleware('can:crm.lead.read');
    Route::patch('/leads/{lead}', [LeadController::class, 'update'])->middleware('can:crm.lead.update');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->middleware('can:crm.lead.convert');
    Route::post('/leads/{lead}/disqualify', [LeadController::class, 'disqualify'])->middleware('can:crm.lead.convert');

    // Opportunities and pipeline
    Route::get('/pipeline', [OpportunityController::class, 'pipeline'])->middleware('can:crm.opportunity.read');
    Route::get('/opportunities', [OpportunityController::class, 'index'])->middleware('can:crm.opportunity.read');
    Route::post('/opportunities', [OpportunityController::class, 'store'])->middleware('can:crm.opportunity.create');
    Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])->middleware('can:crm.opportunity.read');
    Route::patch('/opportunities/{opportunity}', [OpportunityController::class, 'update'])->middleware('can:crm.opportunity.update');
    Route::post('/opportunities/{opportunity}/stage', [OpportunityController::class, 'stage'])->middleware('can:crm.opportunity.update');
    Route::post('/opportunities/{opportunity}/win', [OpportunityController::class, 'win'])->middleware('can:crm.opportunity.close');
    Route::post('/opportunities/{opportunity}/lose', [OpportunityController::class, 'lose'])->middleware('can:crm.opportunity.close');

    // Activities of a lead or an opportunity
    Route::get('/leads/{lead}/activities', [ActivityController::class, 'forLead'])->middleware('can:crm.activity.read');
    Route::post('/leads/{lead}/activities', [ActivityController::class, 'storeForLead'])->middleware('can:crm.activity.manage');
    Route::get('/opportunities/{opportunity}/activities', [ActivityController::class, 'forOpportunity'])->middleware('can:crm.activity.read');
    Route::post('/opportunities/{opportunity}/activities', [ActivityController::class, 'storeForOpportunity'])->middleware('can:crm.activity.manage');
    Route::post('/activities/{activity}/complete', [ActivityController::class, 'complete'])->middleware('can:crm.activity.manage');
    Route::delete('/activities/{activity}', [ActivityController::class, 'destroy'])->middleware('can:crm.activity.manage');
});
