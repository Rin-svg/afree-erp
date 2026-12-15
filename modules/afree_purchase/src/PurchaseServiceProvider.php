<?php

declare(strict_types=1);

namespace Afree\Purchase;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class PurchaseServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_purchase';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'purchase');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'purchase');
    }
}
