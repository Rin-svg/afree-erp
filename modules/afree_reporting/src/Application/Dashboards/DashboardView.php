<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Reporting\Application\Kpi\KpiService;
use Afree\Reporting\Application\Kpi\Period;
use Afree\Reporting\Application\Reports\ReportCatalog;
use Afree\Reporting\Domain\WidgetType;
use Afree\Reporting\Infrastructure\Dashboard;
use Afree\Reporting\Infrastructure\Widget;

/** Prépare un tableau de bord pour l'affichage : chaque widget avec sa valeur actuelle. */
final class DashboardView
{
    public function __construct(
        private readonly KpiService $kpis,
        private readonly ReportCatalog $reports,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(Dashboard $dashboard, Period $period, string $currency): array
    {
        $kpis = [];
        foreach ($this->kpis->all($period, $currency) as $kpi) {
            $kpis[$kpi->code] = $kpi;
        }

        $widgets = [];
        foreach ($dashboard->widgets as $widget) {
            /** @var Widget $widget */
            $item = $widget->toApiArray();
            if ($widget->type === WidgetType::Kpi->value) {
                $item['kpi'] = isset($kpis[$widget->reference]) ? $kpis[$widget->reference]->toArray() : null;
            } elseif ($this->reports->exists($widget->reference)) {
                $item['report'] = $this->reports->definition($widget->reference)->toApiArray();
            }
            $widgets[] = $item;
        }

        return [...$dashboard->toApiArray(), 'period' => $period->toArray(), 'widgets' => $widgets];
    }
}
