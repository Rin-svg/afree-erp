<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_demo',
        'status' => 'active',
    ],
]);
