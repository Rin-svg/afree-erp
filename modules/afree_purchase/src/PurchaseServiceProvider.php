<?php

declare(strict_types=1);

namespace Afree\Purchase;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Purchase\Contracts\Services\PurchaseOrderQuery;
use Afree\Purchase\Contracts\Services\PurchaseOrderStatusUpdater;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderQuery;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderStatusUpdater;

final class PurchaseServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_purchase';
    }

    public function register(): void
    {
        $this->app->bind(PurchaseOrderQuery::class, EloquentPurchaseOrderQuery::class);
        $this->app->bind(PurchaseOrderStatusUpdater::class, EloquentPurchaseOrderStatusUpdater::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadMigrationsFrom(__DIR__.'/../migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'afree_purchase');
    }
}
