<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Dashboards;

use Afree\Reporting\Application\Kpi\KpiService;
use Afree\Reporting\Application\Reports\ReportCatalog;
use Afree\Reporting\Domain\WidgetType;

/** Vérifie qu'un widget pointe vers un indicateur ou un rapport qui existe. */
final class WidgetReference
{
    public function __construct(
        private readonly KpiService $kpis,
        private readonly ReportCatalog $reports,
    ) {}

    public function exists(WidgetType $type, string $reference): bool
    {
        return match ($type) {
            WidgetType::Kpi => in_array($reference, $this->kpis->codes(), true),
            WidgetType::Report => $this->reports->exists($reference),
        };
    }
}
