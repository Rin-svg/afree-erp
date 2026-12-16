<?php

declare(strict_types=1);

namespace Afree\Org;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class OrgServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_org';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'afree_org');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'afree_org');
    }
}
