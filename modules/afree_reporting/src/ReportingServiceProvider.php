<?php

declare(strict_types=1);

namespace Afree\Reporting;

use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Reporting\Console\LoadDemoDataCommand;

final class ReportingServiceProvider extends ModuleServiceProvider
{
    public static function declaredModuleId(): string
    {
        return 'afree_reporting';
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'reporting');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'reporting');

        if ($this->app->runningInConsole()) {
            $this->commands([LoadDemoDataCommand::class]);
        }
    }
}
