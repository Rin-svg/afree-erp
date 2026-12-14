<?php

declare(strict_types=1);

use Afree\Base\Contracts\Navigation\Navigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/base')
    ->middleware(['auth:sanctum', 'afree.active', 'afree.organization', 'afree.mfa'])
    ->group(static function (): void {
        Route::get('/menu', static fn (Request $request, Navigation $navigation): array => [
            'data' => $navigation->for($request->user()),
        ]);
    });
