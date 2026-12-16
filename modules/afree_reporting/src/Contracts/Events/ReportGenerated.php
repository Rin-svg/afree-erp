<?php

declare(strict_types=1);

namespace Afree\Reporting\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Publié quand un rapport a été calculé (lancé ou exporté).
 * Contrat public : les champs du payload ne changent pas sans nouvelle version.
 */
final readonly class ReportGenerated implements IntegrationEvent
{
    public function __construct(
        public string $runId,
        public string $reportCode,
        public string $format,
        public int $rowCount,
        public ?string $requestedBy,
    ) {}

    public static function eventName(): string
    {
        return 'reporting.report_generated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    /** @return array<string, string|int|null> */
    public function payload(): array
    {
        return [
            'run_id' => $this->runId,
            'report_code' => $this->reportCode,
            'format' => $this->format,
            'row_count' => $this->rowCount,
            'requested_by' => $this->requestedBy,
        ];
    }
}
