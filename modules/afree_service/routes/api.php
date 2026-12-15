<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::name('service.health')->get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_service',
        'status' => 'active',
    ],
]);
