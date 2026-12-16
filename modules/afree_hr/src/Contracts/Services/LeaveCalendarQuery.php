<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Services;

use Afree\Hr\Contracts\Dto\LeaveEntry;

/** @since 1.0 */
interface LeaveCalendarQuery
{
    /**
     * Congés approuvés qui chevauchent la période (dates Y-m-d incluses).
     *
     * @return list<LeaveEntry>
     */
    public function between(string $from, string $to): array;
}
