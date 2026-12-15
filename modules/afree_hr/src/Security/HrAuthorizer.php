<?php

declare(strict_types=1);

namespace Afree\Hr\Security;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/** Contrôle des permissions « hr.* » déclarées dans module.json. */
final class HrAuthorizer
{
    public function allows(string $permission): bool
    {
        return Gate::allows($permission);
    }

    /** @throws AuthorizationException */
    public function authorize(string $permission): void
    {
        if (! $this->allows($permission)) {
            throw new AuthorizationException();
        }
    }
}
