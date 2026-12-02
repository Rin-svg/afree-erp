<?php

declare(strict_types=1);

namespace Afree\Base\Authorization;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\CrossOrganizationWrite;
use Afree\Base\Identity\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creates roles, grants permissions to them and assigns them to users.
 * Callers wrap these calls in their use-case transaction.
 */
final class RoleManager
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly RbacAuthorizer $authorizer,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @param  list<string>  $permissions
     */
    public function createRole(
        string $organizationId,
        string $code,
        string $name,
        array $permissions = [],
        bool $administrator = false,
    ): string {
        if (preg_match('/^[a-z][a-z0-9_]{1,63}$/', $code) !== 1) {
            throw new InvalidArgumentException("Invalid role code [{$code}].");
        }

        $id = (string) Str::uuid();
        $now = Carbon::now();
        $this->database->table('base_roles')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'code' => $code,
            'name' => $name,
            'is_administrator' => $administrator,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('base.role.created', 'base_role', $id, ['after' => [
            'organization_id' => $organizationId,
            'code' => $code,
            'name' => $name,
            'is_administrator' => $administrator,
        ]]);
        $this->grant($id, ...$permissions);

        return $id;
    }

    public function grant(string $roleId, string ...$permissions): void
    {
        if ($permissions === []) {
            return;
        }

        $known = $this->database->table('base_permissions')->whereIn('code', $permissions)->pluck('code')->all();
        $unknown = array_values(array_diff($permissions, $known));

        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown permission(s): '.implode(', ', $unknown).'.');
        }

        $this->database->table('base_role_permissions')->insertOrIgnore(array_map(
            static fn (string $code): array => ['role_id' => $roleId, 'permission_code' => $code],
            array_values(array_unique($permissions)),
        ));
        $this->audit->record('base.role.permissions_granted', 'base_role', $roleId, ['granted' => array_values(array_unique($permissions))]);
        $this->authorizer->flush();
    }

    public function revoke(string $roleId, string ...$permissions): void
    {
        $this->database->table('base_role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_code', $permissions)
            ->delete();
        $this->audit->record('base.role.permissions_revoked', 'base_role', $roleId, ['revoked' => array_values($permissions)]);
        $this->authorizer->flush();
    }

    public function assign(User $user, string $roleId): void
    {
        $roleOrganization = $this->database->table('base_roles')->where('id', $roleId)->value('organization_id');

        if ($roleOrganization === null) {
            throw new InvalidArgumentException("Unknown role [{$roleId}].");
        }

        if ((string) $roleOrganization !== $user->organizationId()) {
            throw CrossOrganizationWrite::forModel('role assignment');
        }

        $this->database->table('base_user_roles')->insertOrIgnore([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'created_at' => Carbon::now(),
        ]);
        $this->audit->record('base.user.role_assigned', 'base_user', $user->id, ['role_id' => $roleId]);
        $this->authorizer->flush();
    }

    public function unassign(User $user, string $roleId): void
    {
        $this->database->table('base_user_roles')
            ->where('user_id', $user->id)
            ->where('role_id', $roleId)
            ->delete();
        $this->audit->record('base.user.role_unassigned', 'base_user', $user->id, ['role_id' => $roleId]);
        $this->authorizer->flush();
    }
}
