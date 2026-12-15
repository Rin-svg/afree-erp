<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Reporting\Infrastructure\Dashboard;
use Afree\Reporting\Infrastructure\Widget;
use Illuminate\Database\ConnectionInterface;

/** Ajoute un widget à la fin d'un tableau de bord (ou à la position demandée). */
final class AddWidget
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $dashboardId, array $data): Widget
    {
        return $this->database->transaction(function () use ($dashboardId, $data): Widget {
            /** @var Dashboard $dashboard */
            $dashboard = Dashboard::query()->findOrFail($dashboardId);
            $nextPosition = (int) Widget::query()->where('dashboard_id', $dashboard->id)->max('position') + 1;

            $widget = Widget::query()->create([
                'dashboard_id' => $dashboard->id,
                'type' => $data['type'],
                'reference' => $data['reference'],
                'title' => $data['title'] ?? null,
                'position' => $data['position'] ?? $nextPosition,
                'width' => $data['width'] ?? 1,
            ]);

            $this->audit->record('reporting.widget.added', 'reporting_widget', $widget->id, [
                'after' => $widget->only(['dashboard_id', 'type', 'reference', 'position']),
            ]);

            return $widget;
        });
    }
}
