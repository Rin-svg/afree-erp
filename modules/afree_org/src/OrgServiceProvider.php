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
        $views = __DIR__.'/../resources/views';
        $translations = __DIR__.'/../resources/lang';
        $this->loadViewsFrom($views, 'org');
        $this->loadViewsFrom($views, 'afree_org');
        $this->loadTranslationsFrom($translations, 'org');
        $this->loadTranslationsFrom($translations, 'afree_org');
    }
}
