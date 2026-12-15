<?php

declare(strict_types=1);

namespace Tests\Unit\Reporting;

use Afree\Reporting\Application\Kpi\Period;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PeriodTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_default_period_is_the_current_month_until_today(): void
    {
        Carbon::setTestNow('2026-11-18 09:00:00');

        $this->assertSame(['from' => '2026-11-01', 'to' => '2026-11-18'], Period::between(null, null)->toArray());
    }

    public function test_bounds_are_included(): void
    {
        $period = Period::between('2026-11-01', '2026-11-30');

        $this->assertSame('00:00:00', $period->from->format('H:i:s'));
        $this->assertSame('23:59:59', $period->to->format('H:i:s'));
    }

    public function test_an_inverted_period_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Period::between('2026-11-30', '2026-11-01');
    }
}
