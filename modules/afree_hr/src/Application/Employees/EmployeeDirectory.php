<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Org\Contracts\OrgStructureQuery;
use Illuminate\Support\Facades\DB;

/**
 * Lecture des annuaires des autres modules pour enrichir le dossier employé :
 * comptes utilisateurs (afree_base) et départements (afree_org, facultatif).
 */
final class EmployeeDirectory
{
    /**
     * @return list<array{id: string, code: string, name: string, is_active: bool}>
     */
    public function departments(): array
    {
        if (! app()->bound(OrgStructureQuery::class)) {
            return [];
        }

        $departments = app()->make(OrgStructureQuery::class)->listActiveDepartments();

        return array_map(static fn (array $department): array => [
            'id' => $department['id'],
            'code' => $department['code'],
            'name' => $department['name'],
            'is_active' => $department['is_active'],
        ], $departments);
    }

    public function departmentName(?string $departmentId): ?string
    {
        if ($departmentId === null || $departmentId === '') {
            return null;
        }

        foreach ($this->departments() as $department) {
            if ($department['id'] === $departmentId) {
                return $department['name'];
            }
        }

        return null;
    }

    /**
     * @return list<array{id: string, name: string, email: string, is_active: bool, mfa_enabled: bool, role_ids: list<string>}>
     */
    public function accounts(): array
    {
        if (! app()->bound(AccountAdministration::class)) {
            return [];
        }

        return app()->make(AccountAdministration::class)->listUsers();
    }

    /**
     * Informations complètes sur le compte utilisateur lié (rôles, dernière
     * connexion, langue, date de création).
     *
     * @return array<string, mixed>|null
     */
    public function account(?string $userId): ?array
    {
        if ($userId === null || $userId === '' || ! app()->bound(AccountAdministration::class)) {
            return null;
        }

        $administration = app()->make(AccountAdministration::class);
        $roles = [];
        foreach ($administration->listRoles() as $role) {
            $roles[$role['id']] = $role;
        }

        foreach ($administration->listUsers() as $user) {
            if ($user['id'] !== $userId) {
                continue;
            }

            $userRoles = [];
            foreach ($user['role_ids'] as $roleId) {
                $role = $roles[$roleId] ?? null;
                $userRoles[] = [
                    'id' => $roleId,
                    'name' => $role['name'] ?? $roleId,
                    'code' => $role['code'] ?? null,
                    'is_administrator' => $role['is_administrator'] ?? false,
                ];
            }

            $extra = DB::table('base_users')
                ->where('id', $userId)
                ->first(['last_login_at', 'locale', 'created_at', 'profile_photo_path']);

            return [
                ...$user,
                'roles' => $userRoles,
                'role_names' => array_column($userRoles, 'name'),
                'last_login_at' => $extra?->last_login_at,
                'locale' => $extra?->locale,
                'created_at' => $extra?->created_at,
                'has_profile_photo' => $extra?->profile_photo_path !== null,
            ];
        }

        return null;
    }
}
