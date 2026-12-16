<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Identity;

use Illuminate\Validation\ValidationException;

/**
 * Public contract for managing the accounts of the current organization from
 * a business module screen. Implementations enforce organization isolation,
 * role scope and administrator safeguards.
 */
interface AccountAdministration
{
    /**
     * @return list<array{id: string, name: string, email: string, is_active: bool, mfa_enabled: bool, role_ids: list<string>}>
     */
    public function listUsers(): array;

    /**
     * @return list<array{id: string, name: string, code: string, is_administrator: bool}>
     */
    public function listRoles(): array;

    public function userExists(string $userId): bool;

    /**
     * @param  list<string>  $roleIds
     *
     * @throws ValidationException
     */
    public function createUser(string $name, string $email, string $password, array $roleIds): string;

    /**
     * @param  list<string>  $roleIds
     *
     * @throws ValidationException
     */
    public function updateUser(string $actorId, string $userId, string $name, string $email, bool $isActive, array $roleIds): void;

    /**
     * @throws ValidationException
     */
    public function resetMfa(string $actorId, string $userId): void;
}
