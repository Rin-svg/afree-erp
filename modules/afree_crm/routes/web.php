<?php

declare(strict_types=1);

use Afree\Crm\Http\Web\ActivityWebController;
use Afree\Crm\Http\Web\LeadWebController;
use Afree\Crm\Http\Web\OpportunityWebController;
use Afree\Crm\Http\Web\PipelineWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PipelineWebController::class, 'index'])
    ->middleware('can:crm.opportunity.read')
    ->name('crm.index');

// Leads
Route::get('/leads', [LeadWebController::class, 'index'])
    ->middleware('can:crm.lead.read')
    ->name('crm.leads.index');
Route::get('/leads/create', [LeadWebController::class, 'create'])
    ->middleware('can:crm.lead.create')
    ->name('crm.leads.create');
Route::post('/leads', [LeadWebController::class, 'store'])
    ->middleware('can:crm.lead.create')
    ->name('crm.leads.store');
Route::get('/leads/{lead}', [LeadWebController::class, 'show'])
    ->whereUuid('lead')
    ->middleware('can:crm.lead.read')
    ->name('crm.leads.show');
Route::get('/leads/{lead}/edit', [LeadWebController::class, 'edit'])
    ->whereUuid('lead')
    ->middleware(['can:crm.lead.read', 'can:crm.lead.update'])
    ->name('crm.leads.edit');
Route::patch('/leads/{lead}', [LeadWebController::class, 'update'])
    ->whereUuid('lead')
    ->middleware('can:crm.lead.update')
    ->name('crm.leads.update');
Route::post('/leads/{lead}/convert', [LeadWebController::class, 'convert'])
    ->whereUuid('lead')
    ->middleware('can:crm.lead.convert')
    ->name('crm.leads.convert');
Route::post('/leads/{lead}/disqualify', [LeadWebController::class, 'disqualify'])
    ->whereUuid('lead')
    ->middleware('can:crm.lead.convert')
    ->name('crm.leads.disqualify');
Route::post('/leads/{lead}/activities', [ActivityWebController::class, 'storeForLead'])
    ->whereUuid('lead')
    ->middleware('can:crm.activity.manage')
    ->name('crm.leads.activities.store');

// Opportunities
Route::get('/opportunities', [OpportunityWebController::class, 'index'])
    ->middleware('can:crm.opportunity.read')
    ->name('crm.opportunities.index');
Route::get('/opportunities/create', [OpportunityWebController::class, 'create'])
    ->middleware('can:crm.opportunity.create')
    ->name('crm.opportunities.create');
Route::post('/opportunities', [OpportunityWebController::class, 'store'])
    ->middleware('can:crm.opportunity.create')
    ->name('crm.opportunities.store');
Route::get('/opportunities/{opportunity}', [OpportunityWebController::class, 'show'])
    ->whereUuid('opportunity')
    ->middleware('can:crm.opportunity.read')
    ->name('crm.opportunities.show');
Route::get('/opportunities/{opportunity}/edit', [OpportunityWebController::class, 'edit'])
    ->whereUuid('opportunity')
    ->middleware(['can:crm.opportunity.read', 'can:crm.opportunity.update'])
    ->name('crm.opportunities.edit');
Route::patch('/opportunities/{opportunity}', [OpportunityWebController::class, 'update'])
    ->whereUuid('opportunity')
    ->middleware('can:crm.opportunity.update')
    ->name('crm.opportunities.update');
Route::post('/opportunities/{opportunity}/stage', [OpportunityWebController::class, 'stage'])
    ->whereUuid('opportunity')
    ->middleware('can:crm.opportunity.update')
    ->name('crm.opportunities.stage');
Route::post('/opportunities/{opportunity}/win', [OpportunityWebController::class, 'win'])
    ->whereUuid('opportunity')
    ->middleware('can:crm.opportunity.close')
    ->name('crm.opportunities.win');
Route::post('/opportunities/{opportunity}/lose', [OpportunityWebController::class, 'lose'])
    ->whereUuid('opportunity')
    ->middleware('can:crm.opportunity.close')
    ->name('crm.opportunities.lose');
Route::post('/opportunities/{opportunity}/activities', [ActivityWebController::class, 'storeForOpportunity'])
    ->whereUuid('opportunity')
    ->middleware('can:crm.activity.manage')
    ->name('crm.opportunities.activities.store');

// Activities
Route::post('/activities/{activity}/complete', [ActivityWebController::class, 'complete'])
    ->whereUuid('activity')
    ->middleware('can:crm.activity.manage')
    ->name('crm.activities.complete');
Route::delete('/activities/{activity}', [ActivityWebController::class, 'destroy'])
    ->whereUuid('activity')
    ->middleware('can:crm.activity.manage')
    ->name('crm.activities.destroy');
