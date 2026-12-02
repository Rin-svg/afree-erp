<?php

declare(strict_types=1);

namespace Afree\Base\Authorization;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Organizations\HasOrganization;
use Afree\Base\Identity\User;
use Afree\Base\Modules\ModuleRegistry;
use Afree\Base\Modules\ModuleState;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\ConnectionInterface;
use Laravel\Sanctum\Contracts\HasAbilities;

/**
 * Grants a permission when one of the user's roles, inside the user's own
 * organization, grants it (or is an administrator role) and the module that
 * declares the permission is active. Everything else is denied.
 *
 * A request authenticated with an API token is further limited to the
 * token's abilities: a token narrows its user's rights, never widens them.
 *
 * Grants are loaded once per user and kept for the lifetime of the instance,
 * which is scoped to a request or a job.
 */
final class RbacAuthorizer implements Authorizer
{
    /** @var array<string, array{administrator: bool, permissions: array<string, true>}> */
    private array $grants = [];

    /** @var array<string, string>|null module id indexed by permission code */
    private ?array $catalog = null;

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly ModuleRegistry $modules,
    ) {}

    public function allows(?Authenticatable $user, string $permission): bool
    {
        if (! $user instanceof HasOrganization || preg_match(self::PERMISSION_PATTERN, $permission) !== 1) {
            return false;
        }

        if ($user instanceof User && ! $user->is_active) {
            return false;
        }

        // Session users carry no token (null) or a transient one that allows
        // everything; only real API tokens restrict the permission.
        if ($user instanceof User) {
            /** @var HasAbilities|null $token */
            $token = $user->currentAccessToken();

            if ($token !== null && $token->cant($permission)) {
                return false;
            }
        }

        $moduleId = $this->catalog()[$permission] ?? null;

        if ($moduleId === null || ! $this->moduleIsActive($moduleId)) {
            return false;
        }

        $grants = $this->grantsFor((string) $user->getAuthIdentifier(), $user->organizationId());

        return $grants['administrator'] || isset($grants['permissions'][$permission]);
    }

    public function authorize(?Authenticatable $user, string $permission): void
    {
        if (! $this->allows($user, $permission)) {
            throw new AuthorizationException("Permission [{$permission}] is required.");
        }
    }

    /**
     * Forgets cached grants, after roles or permissions changed.
     */
    public function flush(): void
    {
        $this->grants = [];
        $this->catalog = null;
    }

    private function moduleIsActive(string $moduleId): bool
    {
        return $moduleId === 'afree_base' || $this->modules->state($moduleId) === ModuleState::Active;
    }

    /**
     * @return array<string, string>
     */
    private function catalog(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }

        $catalog = [];

        foreach ($this->database->table('base_permissions')->get(['code', 'module_id']) as $row) {
            $catalog[(string) $row->code] = (string) $row->module_id;
        }

        return $this->catalog = $catalog;
    }

    /**
     * @return array{administrator: bool, permissions: array<string, true>}
     */
    private function grantsFor(string $userId, string $organizationId): array
    {
        if (isset($this->grants[$userId])) {
            return $this->grants[$userId];
        }

        $rows = $this->database->table('base_user_roles as ur')
            ->join('base_roles as r', 'r.id', '=', 'ur.role_id')
            ->leftJoin('base_role_permissions as rp', 'rp.role_id', '=', 'r.id')
            ->where('ur.user_id', $userId)
            ->where('r.organization_id', $organizationId)
            ->get(['r.is_administrator', 'rp.permission_code']);

        $grants = ['administrator' => false, 'permissions' => []];

        foreach ($rows as $row) {
            $grants['administrator'] = $grants['administrator'] || (bool) $row->is_administrator;

            if (is_string($row->permission_code)) {
                $grants['permissions'][$row->permission_code] = true;
            }
        }

        return $this->grants[$userId] = $grants;
    }
}
