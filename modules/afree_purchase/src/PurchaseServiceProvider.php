<?php

declare(strict_types=1);

namespace Afree\Purchase;

use Afree\Purchase\Contracts\Services\PurchaseOrderQuery;
use Afree\Purchase\Contracts\Services\PurchaseOrderStatusUpdater;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderQuery;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderStatusUpdater;
use Illuminate\Support\ServiceProvider;

final class PurchaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PurchaseOrderQuery::class, EloquentPurchaseOrderQuery::class);
        $this->app->bind(PurchaseOrderStatusUpdater::class, EloquentPurchaseOrderStatusUpdater::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
