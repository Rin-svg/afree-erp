<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Modules;

use Afree\Base\Modules\Exceptions\ModuleStateException;
use Afree\Base\Modules\ModuleDiscovery;
use Afree\Base\Modules\ModulePath;
use Afree\Base\Modules\ModuleRegistry;
use Afree\Base\Modules\ModuleState;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    public const CONTRACT_VERSION = '1.0.0';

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

        $this->registerServices($moduleId, $module->manifest->serviceBindings());
        $this->registerEventListeners($moduleId, $module->manifest->eventListeners());

        foreach ($module->manifest->routeFiles() as $type => $relativePath) {
            if ($type === 'prefix') {
                continue;
            }

            $routePath = ModulePath::resolve($module->path, $relativePath, directory: false);
            $prefix = $type === 'api'
                ? 'api/v1/'.$module->manifest->routePrefix()
                : $module->manifest->routePrefix();
            $middleware = $type === 'api'
                ? ['throttle:api', 'afree.module:'.$moduleId, 'afree.organization']
                : ['web', 'auth', 'afree.active', 'afree.module:'.$moduleId, 'afree.organization', 'afree.mfa'];

            Route::prefix($prefix)
                ->middleware($middleware)
                ->group($routePath);
        }

        // Route names are set after the routes are added to the collection:
        // refresh the lookup table so route('module.name') and Route::has()
        // see the routes of a module registered after the host routes.
        Route::getRoutes()->refreshNameLookups();

        if ($this->app->runningInConsole()) {
            $this->registerSchedules($moduleId, $module->manifest->schedules());
        }
    }

    /**
     * @param  array<class-string, class-string>  $bindings
     */
    private function registerServices(string $moduleId, array $bindings): void
    {
        foreach ($bindings as $contract => $implementation) {
            $contractExists = interface_exists($contract) || class_exists($contract);
            $implementationIsValid = class_exists($implementation) && is_a($implementation, $contract, true);

            if ($contractExists && $implementationIsValid) {
                $this->app->bind($contract, $implementation);

                continue;
            }

            throw new ModuleStateException(
                "Module [{$moduleId}] declares invalid service binding [{$contract} => {$implementation}].",
            );
        }
    }

    /**
     * @param  array<class-string, list<class-string>>  $events
     */
    private function registerEventListeners(string $moduleId, array $events): void
    {
        $dispatcher = $this->app->make(Dispatcher::class);

        foreach ($events as $eventClass => $listeners) {
            if (class_exists($eventClass) === false) {
                throw new ModuleStateException(
                    "Module [{$moduleId}] declares missing event class [{$eventClass}].",
                );
            }

            foreach ($listeners as $listenerClass) {
                $listenerExists = class_exists($listenerClass);
                $listenerIsCallable = method_exists($listenerClass, 'handle')
                    || method_exists($listenerClass, '__invoke');

                if ($listenerExists === false || $listenerIsCallable === false) {
                    throw new ModuleStateException(
                        "Module [{$moduleId}] declares invalid event listener [{$listenerClass}].",
                    );
                }

                $dispatcher->listen(
                    $eventClass,
                    function (mixed ...$payload) use ($moduleId, $listenerClass): void {
                        if ($this->app->make(ModuleRegistry::class)->state($moduleId) !== ModuleState::Active) {
                            return;
                        }

                        $listener = $this->app->make($listenerClass);

                        if (is_callable($listener)) {
                            $listener(...$payload);

                            return;
                        }

                        call_user_func_array([$listener, 'handle'], $payload);
                    },
                );
            }
        }
    }

    /**
     * @param  list<array{command: string, frequency: string}>  $schedules
     */
    private function registerSchedules(string $moduleId, array $schedules): void
    {
        if ($schedules === []) {
            return;
        }

        $schedule = $this->app->make(Schedule::class);

        foreach ($schedules as $declaration) {
            $event = $schedule->command($declaration['command']);

            match ($declaration['frequency']) {
                'everyMinute' => $event->everyMinute(),
                'everyFiveMinutes' => $event->everyFiveMinutes(),
                'everyTenMinutes' => $event->everyTenMinutes(),
                'hourly' => $event->hourly(),
                'daily' => $event->daily(),
                'weekly' => $event->weekly(),
                default => throw new ModuleStateException(
                    "Module [{$moduleId}] declares unsupported schedule frequency [{$declaration['frequency']}].",
                ),
            };

            $event->when(
                fn (): bool => $this->app->make(ModuleRegistry::class)->state($moduleId) === ModuleState::Active,
            );
        }
    }
}
