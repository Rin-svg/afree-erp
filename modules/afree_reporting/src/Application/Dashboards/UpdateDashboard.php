<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\Dashboard;
use Illuminate\Database\ConnectionInterface;

final class UpdateDashboard
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $dashboardId, array $data): Dashboard
    {
        return $this->database->transaction(function () use ($dashboardId, $data): Dashboard {
            /** @var Dashboard $dashboard */
            $dashboard = Dashboard::query()->findOrFail($dashboardId);
            $before = $dashboard->only(array_keys($data));

            $dashboard->fill($data);
            if ($dashboard->is_default && ($dashboard->isDirty('is_default') || $dashboard->isDirty('role_code'))) {
                DefaultDashboard::clearFor($dashboard->role_code, $dashboard->id);
            }
            $dashboard->save();

            $this->audit->record('reporting.dashboard.updated', 'reporting_dashboard', $dashboard->id, [
                'before' => $before,
                'after' => $dashboard->only(array_keys($data)),
            ]);

            return $dashboard;
        });
    }
}
