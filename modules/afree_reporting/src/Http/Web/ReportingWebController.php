<?php

declare(strict_types=1);

namespace Afree\Reporting\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Reporting\Application\Kpi\KpiService;
use Afree\Reporting\Application\Reports\CsvExporter;
use Afree\Reporting\Application\Reports\ReportCatalog;
use Afree\Reporting\Application\Reports\ReportResult;
use Afree\Reporting\Application\Reports\RunReport;
use Afree\Reporting\Http\ReadsReportingFilters;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Page d'accueil du reporting et lancement des rapports depuis l'interface. */
final class ReportingWebController
{
    use ReadsReportingFilters;

    public function index(
        Request $request,
        KpiService $kpis,
        ReportCatalog $reports,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        [$period, $currency] = $this->filters($request);

        /** @var view-string $view */
        $view = 'reporting::index';

        return view($view, [
            'period' => $period,
            'currency' => $currency,
            'kpis' => $kpis->all($period, $currency),
            'reports' => $reports->definitions(),
            'navigation' => $navigation->for($user),
            'can_run_reports' => $authorizer->allows($user, 'reporting.report.run'),
            'can_export_reports' => $authorizer->allows($user, 'reporting.export.run'),
        ]);
    }

    public function report(
        Request $request,
        string $code,
        RunReport $runReport,
        ReportCatalog $catalog,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        $definition = $this->mapErrors(static fn () => $catalog->definition($code));
        [$period, $currency] = $this->filters($request);

        $result = $this->mapErrors(
            fn (): ReportResult => $runReport($code, $period, $currency, 'web', $this->userId($request)),
        );

        /** @var view-string $view */
        $view = 'reporting::reports.show';

        return view($view, [
            'navigation' => $navigation->for($user),
            'definition' => $definition,
            'result' => $result,
            'period' => $period,
            'currency' => $currency,
            'can_export_reports' => $authorizer->allows($user, 'reporting.export.run'),
        ]);
    }

    public function export(
        Request $request,
        string $code,
        RunReport $runReport,
        CsvExporter $exporter,
    ): Response {
        $format = strtolower((string) $request->query('format', 'csv'));
        $this->mapErrors(static fn () => CsvExporter::assertSupported($format));
        [$period, $currency] = $this->filters($request);

        $result = $this->mapErrors(
            fn (): ReportResult => $runReport($code, $period, $currency, $format, $this->userId($request)),
        );

        return new Response($exporter->toCsv($result), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$exporter->fileName($result).'"',
        ]);
    }
}
