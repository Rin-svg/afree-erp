<?php

declare(strict_types=1);

use Afree\Org\Http\AccountAdminController;
use Afree\Org\Http\CompanyProfileController;
use Afree\Org\Http\TeamController;
use Afree\Org\Http\TeamMemberController;
use Illuminate\Support\Facades\Route;

Route::name('org.teams.index')->get('/teams', [TeamController::class, 'index'])->middleware('can:org.team.read');
Route::name('org.teams.store')->post('/teams', [TeamController::class, 'store'])->middleware('can:org.team.manage');
Route::name('org.teams.update')->patch('/teams/{teamId}', [TeamController::class, 'update'])->whereUuid('teamId')->middleware('can:org.team.manage');

Route::name('org.teams.members.index')->get('/teams/{teamId}/members', [TeamMemberController::class, 'index'])->whereUuid('teamId')->middleware('can:org.team.read');
Route::name('org.teams.members.store')->post('/teams/{teamId}/members', [TeamMemberController::class, 'store'])->whereUuid('teamId')->middleware('can:org.team.manage');
Route::name('org.teams.members.destroy')->delete('/teams/{teamId}/members/{memberId}', [TeamMemberController::class, 'destroy'])->whereUuid(['teamId', 'memberId'])->middleware('can:org.team.manage');

Route::name('org.profile.show')->get('/profile', [CompanyProfileController::class, 'show'])->middleware('can:org.profile.manage');
Route::name('org.profile.upsert')->put('/profile', [CompanyProfileController::class, 'upsert'])->middleware('can:org.profile.manage');

Route::name('org.accounts.index')->get('/accounts', [AccountAdminController::class, 'index'])->middleware('can:org.account.manage');
Route::name('org.accounts.upsert')->put('/accounts', [AccountAdminController::class, 'upsert'])->middleware('can:org.account.manage');
