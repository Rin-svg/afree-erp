<?php

declare(strict_types=1);

use Afree\Org\Http\CompanyProfileController;
use Afree\Org\Http\TeamController;
use Illuminate\Support\Facades\Route;

Route::name('org.teams.index')->get('/teams', [TeamController::class, 'index'])->middleware('can:org.team.read');
Route::name('org.teams.store')->post('/teams', [TeamController::class, 'store'])->middleware('can:org.team.manage');
Route::name('org.teams.update')->patch('/teams/{teamId}', [TeamController::class, 'update'])->whereUuid('teamId')->middleware('can:org.team.manage');

Route::name('org.profile.show')->get('/profile', [CompanyProfileController::class, 'show'])->middleware('can:org.profile.manage');
Route::name('org.profile.upsert')->put('/profile', [CompanyProfileController::class, 'upsert'])->middleware('can:org.profile.manage');
