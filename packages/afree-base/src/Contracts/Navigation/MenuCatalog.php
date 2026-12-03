<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Navigation;

interface MenuCatalog
{
    /**
     * @return list<MenuItem>
     */
    public function items(): array;
}
