<?php

declare(strict_types=1);

namespace Afree\Reporting\Http\Web;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Reporting\Application\Kpi\KpiService;
use Afree\Reporting\Application\Reports\ReportCatalog;
use Afree\Reporting\Http\ReadsReportingFilters;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Page d'accueil du reporting : indicateurs du mois et rapports disponibles. */
final class ReportingWebController
{
    use ReadsReportingFilters;

    public function index(Request $request, KpiService $kpis, ReportCatalog $reports, Navigation $navigation): View
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        [$period, $currency] = $this->filters($request);

        return view('reporting::index', [
            'period' => $period,
            'currency' => $currency,
            'kpis' => $kpis->all($period, $currency),
            'reports' => $reports->definitions(),
            'navigation' => $navigation->for($user),
        ]);
    }
}
