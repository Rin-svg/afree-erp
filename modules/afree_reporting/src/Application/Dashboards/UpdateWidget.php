<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\Widget;
use Illuminate\Database\ConnectionInterface;

final class UpdateWidget
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $dashboardId, string $widgetId, array $data): Widget
    {
        return $this->database->transaction(function () use ($dashboardId, $widgetId, $data): Widget {
            /** @var Widget $widget */
            $widget = Widget::query()->where('dashboard_id', $dashboardId)->findOrFail($widgetId);
            $before = $widget->only(array_keys($data));
            $widget->fill($data)->save();

            $this->audit->record('reporting.widget.updated', 'reporting_widget', $widget->id, [
                'before' => $before,
                'after' => $widget->only(array_keys($data)),
            ]);

            return $widget;
        });
    }
}
