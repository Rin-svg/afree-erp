<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Navigation;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The menu built from the "menus" declared in module.json: only entries of
 * active modules, only those whose permission the user holds, as a tree
 * sorted by order then label. A parent hidden for the user hides its
 * children too.
 */
interface Navigation
{
    /**
     * @return list<MenuItem>
     */
    public function for(?Authenticatable $user): array;
}
