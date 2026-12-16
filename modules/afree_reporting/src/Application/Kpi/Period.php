<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Kpi;

use DateTimeImmutable;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/** Période d'un indicateur ou d'un rapport, bornes incluses. Par défaut : le mois en cours. */
final readonly class Period
{
    private function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {}

    public static function between(?string $from, ?string $to): self
    {
        $start = $from === null ? Carbon::now()->startOfMonth() : Carbon::parse($from)->startOfDay();
        $end = $to === null ? Carbon::now()->endOfDay() : Carbon::parse($to)->endOfDay();

        if ($start->greaterThan($end)) {
            throw new InvalidArgumentException('La date de début doit être avant la date de fin.');
        }

        return new self($start->toDateTimeImmutable(), $end->toDateTimeImmutable());
    }

    public function fromDate(): string
    {
        return $this->from->format('Y-m-d');
    }

    public function toDate(): string
    {
        return $this->to->format('Y-m-d');
    }

    /** @return array{from: string, to: string} */
    public function toArray(): array
    {
        return ['from' => $this->fromDate(), 'to' => $this->toDate()];
    }
}
