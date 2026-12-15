<?php

declare(strict_types=1);

namespace Afree\Service;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class ServiceServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_service';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'service');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'service');
    }
}
