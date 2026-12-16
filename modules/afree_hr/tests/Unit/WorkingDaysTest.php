<?php

declare(strict_types=1);

namespace Afree\Hr\Tests\Unit;

use Afree\Hr\Domain\WorkingDays;
use PHPUnit\Framework\TestCase;

final class WorkingDaysTest extends TestCase
{
    public function test_full_week_counts_five_days(): void
    {
        $this->assertSame(5, WorkingDays::between(new \DateTimeImmutable('2026-12-14'), new \DateTimeImmutable('2026-12-18')));
    }

    public function test_weekend_is_ignored(): void
    {
        // vendredi 18 -> lundi 21 : vendredi + lundi
        $this->assertSame(2, WorkingDays::between(new \DateTimeImmutable('2026-12-18'), new \DateTimeImmutable('2026-12-21')));
        $this->assertSame(0, WorkingDays::between(new \DateTimeImmutable('2026-12-19'), new \DateTimeImmutable('2026-12-20')));
    }

    public function test_fixed_holiday_is_excluded(): void
    {
        // 21 -> 25 décembre 2026 : 5 jours ouvrés dont Noël (vendredi 25)
        $this->assertSame(4, WorkingDays::between(new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2026-12-25'), ['12-25']));
    }

    public function test_reversed_range_returns_zero(): void
    {
        $this->assertSame(0, WorkingDays::between(new \DateTimeImmutable('2026-12-18'), new \DateTimeImmutable('2026-12-14')));
    }
}
