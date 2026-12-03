<?php

declare(strict_types=1);

namespace Afree\Base\Navigation;

use Afree\Base\Contracts\Navigation\MenuCatalog;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Modules\Exceptions\ModuleStateException;
use Afree\Base\Modules\ModuleManager;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Routing\Router;

final class ModuleMenuCatalog implements MenuCatalog
{
    public function __construct(
        private readonly ModuleManager $modules,
        private readonly Gate $gate,
        private readonly Router $router,
    ) {}

    /**
     * @return list<MenuItem>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->modules->activeModules() as $module) {
            foreach ($module->manifest->menus() as $declaration) {
                $permission = $declaration['permission'] ?? null;

                if ($permission !== null && ! $this->gate->allows($permission)) {
                    continue;
                }

                if (! $this->router->has($declaration['route'])) {
                    throw new ModuleStateException(
                        "Module [{$module->manifest->id}] declares menu route [{$declaration['route']}] that is not registered.",
                    );
                }

                $items[] = new MenuItem(
                    id: $declaration['id'],
                    moduleId: $module->manifest->id,
                    label: $declaration['label'],
                    route: $declaration['route'],
                    permission: $permission,
                );
            }
        }

        return $items;
    }
}
