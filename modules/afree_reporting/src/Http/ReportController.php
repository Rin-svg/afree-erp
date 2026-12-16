<?php

declare(strict_types=1);

namespace Afree\Reporting\Http;

use Afree\Reporting\Application\Reports\CsvExporter;
use Afree\Reporting\Application\Reports\ReportCatalog;
use Afree\Reporting\Application\Reports\ReportResult;
use Afree\Reporting\Application\Reports\RunReport;
use Afree\Reporting\Infrastructure\ReportDefinition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ReportController
{
    use ReadsReportingFilters;

    public function index(ReportCatalog $catalog): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map(static fn (ReportDefinition $definition): array => $definition->toApiArray(), $catalog->definitions()),
        ]);
    }

    public function run(string $code, Request $request, RunReport $runReport): JsonResponse
    {
        [$period, $currency] = $this->filters($request);
        $result = $this->mapErrors(fn (): ReportResult => $runReport($code, $period, $currency, 'json', $this->userId($request)));

        return new JsonResponse(['data' => $result->toArray()]);
    }

    public function export(string $code, Request $request, RunReport $runReport, CsvExporter $exporter): Response
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        $this->mapErrors(static fn () => CsvExporter::assertSupported($format));
        [$period, $currency] = $this->filters($request);

        $result = $this->mapErrors(fn (): ReportResult => $runReport($code, $period, $currency, $format, $this->userId($request)));

        return new Response($exporter->toCsv($result), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$exporter->fileName($result).'"',
        ]);
    }
}
