<?php

declare(strict_types=1);

namespace Tests\Unit\Hr;

use Afree\Hr\Domain\WorkingDays;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WorkingDaysTest extends TestCase
{
    /** @return iterable<string, array{0: string, 1: string, 2: int}> */
    public static function periods(): iterable
    {
        yield 'un lundi' => ['2026-11-09', '2026-11-09', 1];
        yield 'du vendredi au lundi' => ['2026-11-06', '2026-11-09', 2];
        yield 'un week-end' => ['2026-11-07', '2026-11-08', 0];
        yield 'deux semaines' => ['2026-11-02', '2026-11-13', 10];
        yield 'le mois de novembre 2026' => ['2026-11-01', '2026-11-30', 21];
        yield 'fin avant début' => ['2026-11-10', '2026-11-09', 0];
    }

    #[DataProvider('periods')]
    public function test_only_monday_to_friday_are_counted(string $from, string $to, int $expected): void
    {
        $this->assertSame($expected, WorkingDays::between($from, $to));
    }
}
