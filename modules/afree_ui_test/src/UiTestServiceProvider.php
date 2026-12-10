<?php

declare(strict_types=1);

namespace Afree\Ui\Test;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;

final class UiTestServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_ui_test';
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'afree_ui_test');
    }
}
