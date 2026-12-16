<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Illuminate\Database\ConnectionInterface;

/**
 * Codes des rôles d'un utilisateur, pour afficher « ses » tableaux de bord.
 * Lit les tables du socle (base_roles, base_user_roles), jamais celles d'un autre module.
 */
final class UserRoleCodes
{
    public function __construct(
        private readonly ConnectionInterface $database,
    ) {}

    /** @return list<string> */
    public function of(string $userId): array
    {
        return $this->database->table('base_user_roles')
            ->join('base_roles', 'base_roles.id', '=', 'base_user_roles.role_id')
            ->where('base_user_roles.user_id', $userId)
            ->pluck('base_roles.code')
            ->map(static fn (mixed $code): string => (string) $code)
            ->values()
            ->all();
    }
}
