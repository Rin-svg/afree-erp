<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Reporting\Infrastructure\Dashboard;

/** Règle : un seul tableau de bord par défaut pour un même rôle (null = tout le monde). */
final class DefaultDashboard
{
    public static function clearFor(?string $roleCode, ?string $exceptId = null): void
    {
        Dashboard::query()
            ->where('is_default', true)
            ->when($roleCode === null, static fn ($query) => $query->whereNull('role_code'), static fn ($query) => $query->where('role_code', $roleCode))
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->update(['is_default' => false]);
    }
}
