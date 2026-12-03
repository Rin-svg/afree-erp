<?php

declare(strict_types=1);

namespace Afree\Base\Events;

use Afree\Base\Modules\ModuleManager;

/**
 * Listener classes declared in module.json by the modules that are active.
 *
 * Built from the manifests and the registry rather than from service
 * providers, so the outbox relay finds module listeners in console processes
 * (where module providers are not booted) and stops calling the listeners of
 * a module as soon as it is disabled.
 */
final class ModuleSubscriptions
{
    /** @var array<string, list<class-string>>|null */
    private ?array $listeners = null;

    public function __construct(
        private readonly ModuleManager $modules,
    ) {}

    /**
     * Forgets the cached map; the relay calls it at the start of every run.
     */
    public function refresh(): void
    {
        $this->listeners = null;
    }

    /**
     * @return list<class-string>
     */
    public function listenersFor(string $eventKey): array
    {
        $this->listeners ??= $this->build();

        return $this->listeners[$eventKey] ?? [];
    }

    /**
     * @return array<string, list<class-string>>
     */
    private function build(): array
    {
        $listeners = [];

        foreach ($this->modules->activeModules() as $module) {
            foreach ($module->manifest->subscriptions() as $eventKey => $classes) {
                foreach ($classes as $class) {
                    $listeners[$eventKey][] = $class;
                }
            }
        }

        return $listeners;
    }
}
