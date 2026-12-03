<?php

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        RateLimiter::for('api', static fn ($request): Limit => Limit::perMinute(
            $request->user() ? 120 : 60,
        )->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
