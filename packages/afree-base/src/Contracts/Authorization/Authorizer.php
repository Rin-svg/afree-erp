<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Authorization;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Role-based access control on named permissions "<module>.<resource>.<action>".
 *
 * Permission codes are also Laravel Gate abilities, so modules can use
 * Gate::allows('sales.order.confirm'), $user->can(...), the "can:" route
 * middleware or @can in Blade.
 */
interface Authorizer
{
    /** Shape of a permission code; other Gate abilities are left to policies. */
    public const string PERMISSION_PATTERN = '/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/';

    public function allows(?Authenticatable $user, string $permission): bool;

    /**
     * @throws AuthorizationException
     */
    public function authorize(?Authenticatable $user, string $permission): void;
}
