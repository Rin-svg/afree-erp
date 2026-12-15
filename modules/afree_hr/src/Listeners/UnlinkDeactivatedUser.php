<?php

declare(strict_types=1);

namespace Afree\Hr\Listeners;

use Afree\Base\Events\Idempotent;
use Afree\Hr\Infrastructure\Models\Employee;

/** Quand un compte est désactivé dans afree_org, on détache le compte du dossier employé (le dossier est conservé). */
final class UnlinkDeactivatedUser
{
    public int $tries = 3;

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    #[Idempotent]
    public function handle(object $event): void
    {
        // Listener asynchrone : pas d'utilisateur connecté, donc pas de portée « organisation » automatique.
        Employee::withoutGlobalScopes()->where('user_id', $event->userId)->update(['user_id' => null]);
    }
}
