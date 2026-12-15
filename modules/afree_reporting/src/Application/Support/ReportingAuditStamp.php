<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

use DateTimeImmutable;

final class ReportingAuditStamp
{
/**
* @return array{report_code: string, executed_by: ?int, executed_at: string, status: string}
*/
public function create(string $reportCode, ?int $userId, string $status = 'completed'): array
{
return [
'report_code' => trim($reportCode),
'executed_by' => $userId,
'executed_at' => (new DateTimeImmutable('now'))->format(DateTimeImmutable::ATOM),
'status' => trim($status) !== '' ? trim($status) : 'completed',
];
}
}
