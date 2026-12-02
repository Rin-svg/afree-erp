<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Organizations;

/**
 * Implemented by authenticated principals (users, API clients) that belong
 * to exactly one organization.
 */
interface HasOrganization
{
    public function organizationId(): string;
}
