<?php

declare(strict_types=1);

namespace Afree\Hr;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class HrServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_hr';
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'hr');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'hr');
    }
}
