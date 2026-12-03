<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Authorization\PermissionCatalog;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Base\Events\Modules\ModuleActivated;
use Afree\Base\Events\Modules\ModuleDisabled;
use Afree\Base\Modules\Exceptions\DependencyException;
use Afree\Base\Modules\Exceptions\ModuleException;
use Afree\Base\Modules\Exceptions\ModuleStateException;
use Illuminate\Database\ConnectionInterface;
use Throwable;

final class ModuleManager
{
    public function __construct(
        private readonly ModuleDiscovery $discovery,
        private readonly DependencyResolver $resolver,
        private readonly ModuleRegistry $registry,
        private readonly ModuleMigrator $migrator,
        private readonly ConnectionInterface $database,
        private readonly PermissionCatalog $permissions,
    ) {}

    /**
     * @return list<DiscoveredModule>
     */
    public function discover(): array
    {
        $modules = $this->discovery->discover();
        $this->resolver->resolve($modules);

        foreach ($modules as $module) {
            $this->registry->recordDiscovered($module->manifest);
        }

        return $modules;
    }

    /**
     * @return list<DiscoveredModule>
     */
    public function validate(): array
    {
        return $this->resolver->resolve($this->discovery->discover());
    }

    public function activate(string $moduleId): void
    {
        foreach ($this->requiredModules($moduleId) as $module) {
            $this->activateModule($module);
        }
    }

    public function install(string $moduleId): void
    {
        foreach ($this->requiredModules($moduleId) as $module) {
            $this->installModule($module);
        }
    }

    public function update(string $moduleId): void
    {
        $module = $this->findModule($moduleId);
        $state = $this->registry->state($moduleId);

        if (! in_array($state, [ModuleState::Installed, ModuleState::Active, ModuleState::Disabled], true)) {
            throw new ModuleStateException(
                "Module [{$moduleId}] must be installed before it can be updated.",
            );
        }

        $this->assertValidProvider($module);

        $this->database->transaction(function () use ($module): void {
            $this->migrator->install($module);
            $this->permissions->sync($module->manifest->id, $module->manifest->permissions());
            $this->registry->markUpdated($module->manifest);
        });
    }

    /**
     * @return list<DiscoveredModule>
     */
    private function requiredModules(string $moduleId): array
    {
        $ordered = $this->validate();
        $modules = [];

        foreach ($ordered as $module) {
            $modules[$module->manifest->id] = $module;
        }

        $target = $modules[$moduleId] ?? throw new ModuleStateException("Unknown module [{$moduleId}].");
        $required = [];
        $collectRequired = function (DiscoveredModule $current) use (&$collectRequired, &$required, $modules): void {
            $required[$current->manifest->id] = true;

            foreach ($current->manifest->requiredDependencies as $dependencyId => $_constraint) {
                if (isset($modules[$dependencyId])) {
                    $collectRequired($modules[$dependencyId]);
                }
            }
        };
        $collectRequired($target);

        return array_values(array_filter(
            $ordered,
            static fn (DiscoveredModule $module): bool => isset($required[$module->manifest->id]),
        ));
    }

    private function findModule(string $moduleId): DiscoveredModule
    {
        foreach ($this->validate() as $module) {
            if ($module->manifest->id === $moduleId) {
                return $module;
            }
        }

        throw new ModuleStateException("Unknown module [{$moduleId}].");
    }

    private function installModule(DiscoveredModule $module): void
    {
        $manifest = $module->manifest;
        $moduleId = $manifest->id;
        $this->registry->recordDiscovered($manifest);

        if (in_array($this->registry->state($moduleId), [
            ModuleState::Installed,
            ModuleState::Active,
            ModuleState::Disabled,
        ], true)) {
            return;
        }

        try {
            $this->assertValidProvider($module);
            $this->database->transaction(function () use ($manifest, $module): void {
                $this->migrator->install($module);
                $this->permissions->sync($manifest->id, $manifest->permissions());
                $this->registry->markInstalled($manifest);
            });
        } catch (Throwable $exception) {
            $this->recordInstallationFailure($manifest, $exception);
        }
    }

    private function activateModule(DiscoveredModule $module): void
    {
        $manifest = $module->manifest;
        $moduleId = $manifest->id;
        $this->registry->recordDiscovered($manifest);

        $state = $this->registry->state($moduleId);

        if ($state === ModuleState::Active) {
            return;
        }

        $wasInstalled = in_array($state, [
            ModuleState::Installed,
            ModuleState::Disabled,
        ], true);

        try {
            $this->assertValidProvider($module);

            $this->database->transaction(function () use ($manifest, $module, $wasInstalled): void {
                $this->migrator->install($module);
                $this->permissions->sync($manifest->id, $manifest->permissions());

                if (! $wasInstalled) {
                    $this->registry->markInstalled($manifest);
                }

                $this->registry->markActive($manifest);
            });
        } catch (Throwable $exception) {
            $this->recordInstallationFailure($manifest, $exception);
        }

        event(new ModuleActivated($manifest->id, $manifest->version));
    }

    private function assertValidProvider(DiscoveredModule $module): void
    {
        $manifest = $module->manifest;
        $moduleId = $manifest->id;

        if (! class_exists($manifest->provider)) {
            throw new ModuleStateException(
                "Provider [{$manifest->provider}] for module [{$moduleId}] could not be autoloaded.",
            );
        }

        $provider = $manifest->provider;

        if (! is_subclass_of($provider, ModuleServiceProvider::class)) {
            throw new ModuleStateException(
                "Provider [{$manifest->provider}] must extend [".ModuleServiceProvider::class.'].',
            );
        }

        $declaredModuleId = $provider::declaredModuleId();

        if ($declaredModuleId !== $moduleId) {
            throw new ModuleStateException(
                "Provider [{$manifest->provider}] declares module id [{$declaredModuleId}], expected [{$moduleId}].",
            );
        }

        foreach ($manifest->subscriptions() as $eventKey => $listeners) {
            foreach ($listeners as $listener) {
                if (! class_exists($listener) || ! is_subclass_of($listener, EventListener::class)) {
                    throw new ModuleStateException(
                        "Listener [{$listener}] for [{$eventKey}] of module [{$moduleId}] must exist and implement [".EventListener::class.'].',
                    );
                }
            }
        }
    }

    private function recordInstallationFailure(ModuleManifest $manifest, Throwable $exception): never
    {
        try {
            $this->registry->markError($manifest, $exception::class);
        } catch (Throwable $registryException) {
            throw new ModuleException(
                "Module [{$manifest->id}] installation failed and its error state could not be recorded [".
                $registryException::class.'].',
                previous: $exception,
            );
        }

        throw $exception;
    }

    public function deactivate(string $moduleId): void
    {
        $modules = $this->discovery->discover();
        $target = null;

        foreach ($modules as $module) {
            if ($module->manifest->id === $moduleId) {
                $target = $module;
                break;
            }
        }

        if ($target === null) {
            throw new ModuleStateException("Unknown module [{$moduleId}].");
        }

        if ($this->registry->state($moduleId) !== ModuleState::Active) {
            throw new ModuleStateException("Module [{$moduleId}] is not active.");
        }

        foreach ($modules as $module) {
            if (
                $module->manifest->id !== $moduleId
                && isset($module->manifest->requiredDependencies[$moduleId])
                && $this->registry->state($module->manifest->id) === ModuleState::Active
            ) {
                throw new DependencyException(
                    "Module [{$moduleId}] cannot be disabled while required active module [{$module->manifest->id}] depends on it.",
                );
            }
        }

        $this->database->transaction(function () use ($target): void {
            $this->registry->markDisabled($target->manifest);
        });

        event(new ModuleDisabled($target->manifest->id, $target->manifest->version));
    }

    /**
     * @return list<DiscoveredModule>
     */
    public function activeModules(): array
    {
        $modules = $this->validate();
        $activeIds = array_fill_keys($this->registry->activeModuleIds(), true);

        return array_values(array_filter(
            $modules,
            static fn (DiscoveredModule $module): bool => isset($activeIds[$module->manifest->id]),
        ));
    }
}
