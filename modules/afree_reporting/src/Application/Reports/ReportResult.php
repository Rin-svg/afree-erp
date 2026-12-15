<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Reports;

use Afree\Reporting\Application\Kpi\KpiResult;
use Afree\Reporting\Application\Kpi\Period;

/** Résultat d'un rapport : colonnes, lignes et état (complet ou données indisponibles). */
final readonly class ReportResult
{
    /**
     * @param  list<array{key: string, label: string}>  $columns
     * @param  list<array<string, string|int|bool|null>>  $rows
     */
    public function __construct(
        public string $code,
        public string $name,
        public Period $period,
        public array $columns,
        public array $rows,
        public bool $available,
        public ?string $runId = null,
    ) {}

    public function withRunId(string $runId): self
    {
        return new self($this->code, $this->name, $this->period, $this->columns, $this->rows, $this->available, $runId);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'run_id' => $this->runId,
            'report' => $this->code,
            'name' => $this->name,
            'period' => $this->period->toArray(),
            'status' => $this->available ? 'completed' : KpiResult::STATUS_UNAVAILABLE,
            'message' => $this->available ? null : KpiResult::UNAVAILABLE_MESSAGE,
            'columns' => $this->columns,
            'rows' => $this->rows,
        ];
    }
}
