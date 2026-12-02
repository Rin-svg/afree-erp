<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Modules;

use Afree\Base\Modules\Exceptions\ModuleStateException;
use Afree\Base\Modules\ModuleDiscovery;
use Afree\Base\Modules\ModulePath;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract public static function declaredModuleId(): string;

    public function boot(): void
    {
        $moduleId = static::declaredModuleId();
        $module = null;

        foreach ($this->app->make(ModuleDiscovery::class)->discover() as $discoveredModule) {
            if ($discoveredModule->manifest->id === $moduleId) {
                $module = $discoveredModule;
                break;
            }
        }

        if ($module === null) {
            throw new ModuleStateException("Provider for module [{$moduleId}] has no discovered manifest.");
        }

        foreach ($module->manifest->routeFiles() as $type => $relativePath) {
            if ($type === 'prefix') {
                continue;
            }

            $routePath = ModulePath::resolve($module->path, $relativePath, directory: false);
            $prefix = $type === 'api'
                ? 'api/v1/'.$module->manifest->routePrefix()
                : $module->manifest->routePrefix();

            Route::prefix($prefix)
                ->middleware(['afree.module:'.$moduleId, 'afree.organization'])
                ->group($routePath);
        }
    }
}
