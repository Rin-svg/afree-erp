<?php

declare(strict_types=1);

namespace Afree\Crm;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class CrmServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_crm';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'crm');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'crm');
    }
}
