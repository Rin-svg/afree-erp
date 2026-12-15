<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\Dashboard;
use Illuminate\Database\ConnectionInterface;

/** Crée un tableau de bord. Un seul tableau par défaut par rôle (ou pour tous). */
final class CreateDashboard
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data, ?string $userId): Dashboard
    {
        return $this->database->transaction(function () use ($data, $userId): Dashboard {
            $isDefault = (bool) ($data['is_default'] ?? false);
            if ($isDefault) {
                DefaultDashboard::clearFor($data['role_code'] ?? null);
            }

            $dashboard = Dashboard::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'role_code' => $data['role_code'] ?? null,
                'is_default' => $isDefault,
                'created_by' => $userId,
            ]);

            $this->audit->record('reporting.dashboard.created', 'reporting_dashboard', $dashboard->id, [
                'after' => $dashboard->only(['name', 'role_code', 'is_default']),
            ]);

            return $dashboard;
        });
    }
}
