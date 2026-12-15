<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\Widget;
use Illuminate\Database\ConnectionInterface;

final class RemoveWidget
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $dashboardId, string $widgetId): void
    {
        $this->database->transaction(function () use ($dashboardId, $widgetId): void {
            /** @var Widget $widget */
            $widget = Widget::query()->where('dashboard_id', $dashboardId)->findOrFail($widgetId);
            $snapshot = $widget->only(['dashboard_id', 'type', 'reference']);
            $widget->delete();

            $this->audit->record('reporting.widget.removed', 'reporting_widget', $widgetId, ['before' => $snapshot]);
        });
    }
}
