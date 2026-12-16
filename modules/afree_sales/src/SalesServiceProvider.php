<?php

declare(strict_types=1);

namespace Afree\Sales;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class SalesServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_sales';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sales');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'sales');
    }
}
