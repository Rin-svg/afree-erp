<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Hr\Contracts\Dto\LeaveEntry;
use Afree\Hr\Contracts\Services\LeaveCalendarQuery;
use Afree\Hr\Domain\Enums\LeaveStatus;
use Afree\Hr\Infrastructure\Models\LeaveRequest;

final class EloquentLeaveCalendarQuery implements LeaveCalendarQuery
{
    public function between(string $from, string $to): array
    {
        return LeaveRequest::query()
            ->with('leaveType')
            ->where('status', LeaveStatus::Approved->value)
            ->whereDate('starts_on', '<=', $to)
            ->whereDate('ends_on', '>=', $from)
            ->orderBy('starts_on')
            ->get()
            ->map(static fn (LeaveRequest $r): LeaveEntry => new LeaveEntry(
                leaveRequestId: $r->id,
                employeeId: $r->employee_id,
                leaveTypeCode: $r->leaveType->code,
                startsOn: $r->starts_on->toDateString(),
                endsOn: $r->ends_on->toDateString(),
                days: $r->days,
                status: $r->status->value,
            ))
            ->all();
    }
}
