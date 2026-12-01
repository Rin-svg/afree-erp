<?php

declare(strict_types=1);

namespace Afree\Demo;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class DemoServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_demo';
    }

    public function boot(): void
    {
        Route::prefix('api/v1/demo')->group(__DIR__.'/../routes/api.php');
    }
}
