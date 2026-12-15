<?php

declare(strict_types=1);

namespace Afree\Base\Navigation;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Modules\ModuleManager;
use Illuminate\Contracts\Auth\Authenticatable;

final class ModuleNavigation implements Navigation
{
    public function __construct(
        private readonly ModuleManager $modules,
        private readonly Authorizer $authorizer,
    ) {}

    public function for(?Authenticatable $user): array
    {
        /** @var array<string, MenuItem> $items */
        $items = [];
        /** @var array<string, string> $parents */
        $parents = [];
        $translations = __('modules');

        foreach ($this->modules->activeModules() as $module) {
            foreach ($module->manifest->menus() as $menu) {
                $permission = $menu['permission'] ?? null;
                $label = is_array($translations) && is_string($translations[$menu['id']] ?? null)
                    ? $translations[$menu['id']]
                    : $menu['label'];

                if ($permission !== null && ! $this->authorizer->allows($user, $permission)) {
                    continue;
                }

                $items[$menu['id']] = new MenuItem(
                    id: $menu['id'],
                    module: $module->manifest->id,
                    label: $label,
                    path: $menu['path'] ?? '/',
                    icon: $menu['icon'] ?? null,
                    order: $menu['order'] ?? 100,
                );

                if (isset($menu['parent']) && $menu['parent'] !== $menu['id']) {
                    $parents[$menu['id']] = $menu['parent'];
                }
            }
        }

        return $this->children(null, $items, $parents);
    }

    /**
     * @param  array<string, MenuItem>  $items
     * @param  array<string, string>  $parents
     * @return list<MenuItem>
     */
    private function children(?string $parentId, array $items, array $parents): array
    {
        $children = [];

        foreach ($items as $id => $item) {
            if (($parents[$id] ?? null) === $parentId) {
                $children[] = $item->withChildren($this->children($id, $items, $parents));
            }
        }

        usort(
            $children,
            static fn (MenuItem $left, MenuItem $right): int => [$left->order, $left->label] <=> [$right->order, $right->label],
        );

        return $children;
    }
}
