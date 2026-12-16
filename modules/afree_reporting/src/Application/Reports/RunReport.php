<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Reports;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Reporting\Application\Kpi\Period;
use Afree\Reporting\Contracts\Events\ReportGenerated;
use Afree\Reporting\Infrastructure\ReportRun;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Lance un rapport, garde une trace dans reporting_report_runs
 * et publie reporting.report_generated.v1 quand le rapport est complet.
 */
final class RunReport
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly ReportCatalog $catalog,
        private readonly EventPublisher $events,
    ) {}

    public function __invoke(string $code, Period $period, string $currency, string $format, ?string $requestedBy): ReportResult
    {
        $result = $this->catalog->run($code, $period, $currency);

        return $this->database->transaction(function () use ($result, $code, $period, $currency, $format, $requestedBy): ReportResult {
            $run = ReportRun::query()->create([
                'report_code' => $code,
                'status' => $result->available ? ReportRun::STATUS_COMPLETED : ReportRun::STATUS_UNAVAILABLE,
                'format' => $format,
                'filters' => [...$period->toArray(), 'currency' => $currency],
                'row_count' => count($result->rows),
                'requested_by' => $requestedBy,
                'ran_at' => Carbon::now(),
            ]);

            if ($result->available) {
                $this->events->publish(new ReportGenerated($run->id, $code, $format, count($result->rows), $requestedBy));
            }

            return $result->withRunId($run->id);
        });
    }
}
