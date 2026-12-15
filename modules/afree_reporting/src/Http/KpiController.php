<?php

declare(strict_types=1);

namespace Afree\Reporting\Http;

use Afree\Reporting\Application\Kpi\KpiResult;
use Afree\Reporting\Application\Kpi\KpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class KpiController
{
    use ReadsReportingFilters;

    public function index(Request $request, KpiService $kpis): JsonResponse
    {
        [$period, $currency] = $this->filters($request);

        return new JsonResponse([
            'data' => array_map(static fn (KpiResult $kpi): array => $kpi->toArray(), $kpis->all($period, $currency)),
            'meta' => ['period' => $period->toArray(), 'currency' => $currency],
        ]);
    }
}
