<?php

declare(strict_types=1);

namespace Afree\Base\Identity;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EloquentAccountAdministration implements AccountAdministration
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
        private readonly RoleManager $roles,
        private readonly AuditTrail $audit,
    ) {}

    public function listUsers(): array
    {
        $organizationId = $this->organizations->require();
        $users = User::query()
            ->where('organization_id', $organizationId)
            ->orderBy('name')
            ->get();

        $assignments = $this->database->table('base_user_roles')
            ->whereIn('user_id', $users->modelKeys())
            ->get(['user_id', 'role_id'])
            ->groupBy('user_id')
            ->map(static fn ($rows): array => $rows->pluck('role_id')->map(static fn ($id): string => (string) $id)->values()->all());

        return $users->map(static fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'mfa_enabled' => $user->mfa_enabled_at !== null,
            'role_ids' => $assignments[$user->id] ?? [],
        ])->values()->all();
    }

    public function listRoles(): array
    {
        $organizationId = $this->organizations->require();

        return $this->database->table('base_roles')
            ->where('organization_id', $organizationId)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_administrator'])
            ->map(static fn ($role): array => [
                'id' => (string) $role->id,
                'name' => (string) $role->name,
                'code' => (string) $role->code,
                'is_administrator' => (bool) $role->is_administrator,
            ])->all();
    }

    public function userExists(string $userId): bool
    {
        return $this->database->table('base_users')
            ->where('organization_id', $this->organizations->require())
            ->where('id', $userId)
            ->exists();
    }

    public function createUser(string $name, string $email, string $password, array $roleIds): string
    {
        $organizationId = $this->organizations->require();
        $email = mb_strtolower(trim($email));
        $this->assertEmailIsAvailable($email);
        $this->assertRolesBelongToOrganization($roleIds, $organizationId);

        return DB::transaction(function () use ($name, $email, $password, $roleIds, $organizationId): string {
            $this->database->table('base_organizations')->where('id', $organizationId)->lockForUpdate()->firstOrFail();
            $user = User::query()->create([
                'organization_id' => $organizationId,
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            foreach (array_values(array_unique($roleIds)) as $roleId) {
                $this->roles->assign($user, $roleId);
            }

            $this->audit->record('base.user.created', 'base_user', $user->id, ['after' => [
                'name' => $user->name,
                'email' => $user->email,
                'organization_id' => $organizationId,
            ]]);

            return $user->id;
        });
    }

    public function updateUser(string $actorId, string $userId, string $name, string $email, bool $isActive, array $roleIds): void
    {
        $organizationId = $this->organizations->require();
        $email = mb_strtolower(trim($email));
        $target = $this->database->table('base_users')
            ->where('organization_id', $organizationId)
            ->where('id', $userId)
            ->first();

        if ($target === null) {
            throw ValidationException::withMessages(['userId' => __('ui.validation.user_missing')]);
        }

        $this->assertEmailIsAvailable($email, $userId);
        $this->assertRolesBelongToOrganization($roleIds, $organizationId);

        DB::transaction(function () use ($actorId, $userId, $name, $email, $isActive, $roleIds, $organizationId): void {
            $this->database->table('base_organizations')->where('id', $organizationId)->lockForUpdate()->firstOrFail();
            $user = User::query()
                ->where('organization_id', $organizationId)
                ->whereKey($userId)
                ->lockForUpdate()
                ->firstOrFail();

            $newRoleIds = array_values(array_unique($roleIds));
            $willRemainAdministrator = $this->database->table('base_roles')
                ->where('organization_id', $organizationId)
                ->whereIn('id', $newRoleIds)
                ->where('is_administrator', true)
                ->exists();
            $currentlyAdministrator = $this->database->table('base_user_roles as ur')
                ->join('base_roles as r', 'r.id', '=', 'ur.role_id')
                ->where('ur.user_id', $user->id)
                ->where('r.is_administrator', true)
                ->exists();

            if ($user->id === $actorId && (! $isActive || ($currentlyAdministrator && ! $willRemainAdministrator))) {
                throw ValidationException::withMessages([
                    'role_ids' => __('ui.validation.self_admin_change'),
                ]);
            }

            if ($currentlyAdministrator && (! $isActive || ! $willRemainAdministrator)
                && ! $this->hasOtherActiveAdministrator($user, $organizationId)) {
                throw ValidationException::withMessages([
                    'role_ids' => __('ui.validation.last_admin'),
                ]);
            }

            $before = [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
            ];
            $wasActive = $user->is_active;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'is_active' => $isActive,
                'auth_version' => (int) $user->auth_version + ($wasActive !== $isActive ? 1 : 0),
                'remember_token' => $wasActive && ! $isActive ? Str::random(60) : $user->remember_token,
            ])->save();

            $currentRoleIds = $this->database->table('base_user_roles')
                ->where('user_id', $user->id)
                ->pluck('role_id')
                ->map(static fn ($id): string => (string) $id)
                ->all();

            foreach (array_diff($currentRoleIds, $newRoleIds) as $roleId) {
                $this->roles->unassign($user, $roleId);
            }

            foreach (array_diff($newRoleIds, $currentRoleIds) as $roleId) {
                $this->roles->assign($user, $roleId);
            }

            if ($wasActive && ! $user->is_active) {
                $user->tokens()->delete();
            }

            $this->audit->record('base.user.updated', 'base_user', $user->id, [
                'before' => $before,
                'after' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'auth_version' => $user->auth_version,
                ],
            ]);
        });
    }

    public function resetMfa(string $actorId, string $userId): void
    {
        $organizationId = $this->organizations->require();

        if ($actorId === $userId) {
            throw ValidationException::withMessages([
                'mfa' => __('ui.validation.mfa_reset_self'),
            ]);
        }

        DB::transaction(function () use ($userId, $organizationId): void {
            $this->database->table('base_organizations')->where('id', $organizationId)->lockForUpdate()->firstOrFail();
            $user = User::query()
                ->where('organization_id', $organizationId)
                ->whereKey($userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->mfa_enabled_at === null) {
                throw ValidationException::withMessages(['mfa' => __('ui.validation.mfa_reset_missing')]);
            }

            $user->forceFill([
                'mfa_secret' => null,
                'mfa_enabled_at' => null,
                'mfa_last_counter' => null,
                'auth_version' => (int) $user->auth_version + 1,
                'remember_token' => Str::random(60),
            ])->save();
            $user->tokens()->delete();
            $this->database->table('base_user_recovery_codes')->where('user_id', $user->getKey())->delete();
            $this->audit->record('base.user.mfa_reset', 'base_user', (string) $user->getKey(), [
                'after' => ['mfa_enabled' => false],
            ]);
        });
    }

    private function assertEmailIsAvailable(string $email, ?string $ignoreUserId = null): void
    {
        $query = $this->database->table('base_users')->where('email', $email);

        if ($ignoreUserId !== null) {
            $query->where('id', '!=', $ignoreUserId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => __('ui.users.email')]),
            ]);
        }
    }

    /**
     * @param  list<string>  $roleIds
     */
    private function assertRolesBelongToOrganization(array $roleIds, string $organizationId): void
    {
        $unique = array_values(array_unique($roleIds));

        if ($unique === []) {
            throw ValidationException::withMessages(['role_ids' => __('validation.required', ['attribute' => __('ui.users.roles')])]);
        }

        $known = $this->database->table('base_roles')
            ->where('organization_id', $organizationId)
            ->whereIn('id', $unique)
            ->count();

        if ($known !== count($unique)) {
            throw ValidationException::withMessages(['role_ids' => __('validation.exists', ['attribute' => __('ui.users.roles')])]);
        }
    }

    private function hasOtherActiveAdministrator(User $user, string $organizationId): bool
    {
        return $this->database->table('base_user_roles as ur')
            ->join('base_roles as r', 'r.id', '=', 'ur.role_id')
            ->join('base_users as u', 'u.id', '=', 'ur.user_id')
            ->where('r.organization_id', $organizationId)
            ->where('r.is_administrator', true)
            ->where('u.is_active', true)
            ->where('u.id', '!=', $user->id)
            ->exists();
    }
}
