<?php

declare(strict_types=1);

use Afree\Ui\Test\Http\Controllers\TeamNotesController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TeamNotesController::class, 'index'])->name('ui_test.dashboard');
Route::post('/notes', [TeamNotesController::class, 'store'])->name('ui_test.notes.store');
Route::delete('/notes/{note}', [TeamNotesController::class, 'destroy'])
    ->whereUuid('note')
    ->name('ui_test.notes.destroy');
