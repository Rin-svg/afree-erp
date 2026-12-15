<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\Dashboard;
use Afree\Reporting\Infrastructure\Widget;
use Illuminate\Database\ConnectionInterface;

/** Supprime un tableau de bord et ses widgets. Les données (faits) ne sont pas touchées. */
final class DeleteDashboard
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $dashboardId): void
    {
        $this->database->transaction(function () use ($dashboardId): void {
            /** @var Dashboard $dashboard */
            $dashboard = Dashboard::query()->findOrFail($dashboardId);
            $snapshot = $dashboard->only(['name', 'role_code']);

            Widget::query()->where('dashboard_id', $dashboard->id)->delete();
            $dashboard->delete();

            $this->audit->record('reporting.dashboard.deleted', 'reporting_dashboard', $dashboardId, ['before' => $snapshot]);
        });
    }
}
