<?php

use Afree\Demo\Http\ProbeController;
use Illuminate\Support\Facades\Route;

Route::name('demo.health')->get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_demo',
        'status' => 'active',
    ],
]);

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])->group(static function (): void {
    Route::name('demo.probes')->get('/probes', [ProbeController::class, 'index'])->middleware('can:demo.probe.read');
    Route::post('/probes', [ProbeController::class, 'store'])->middleware('can:demo.probe.create');
});
