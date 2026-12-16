<?php

declare(strict_types=1);

namespace Afree\Billing;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class BillingServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_billing';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'billing');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'billing');
    }
}
