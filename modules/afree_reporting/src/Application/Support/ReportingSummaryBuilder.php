<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

final class ReportingSummaryBuilder
{
/**
* @param list<array{code: string, label: string, source: string, value: int|float|null}> $kpis
* @param list<string> $activeModules
* @param list<string> $availableReports
* @return array<string, mixed>
*/
public function build(
string $from,
string $to,
string $currency,
array $kpis,
array $activeModules,
array $availableReports,
KpiAvailabilityChecker $availabilityChecker
): array {
$items = [];

foreach ($kpis as $kpi) {
$availability = $availabilityChecker->evaluate($kpi['source'], $activeModules);

$items[] = [
'code' => $kpi['code'],
'label' => $kpi['label'],
'source' => $kpi['source'],
'currency' => $currency,
'available' => $availability['available'],
'status_label' => $availability['status_label'],
'value' => $availability['available'] ? $kpi['value'] : null,
];
}

return [
'period' => [
'from' => $from,
'to' => $to,
],
'currency' => $currency,
'kpis' => $items,
'reports' => array_values($availableReports),
];
}
}
