<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Contracts\Services\LeaveCalendarQuery;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LeaveCalendarController
{
    public function __construct(private readonly HrAuthorizer $auth)
    {
    }

    public function __invoke(Request $request, LeaveCalendarQuery $calendar): JsonResponse
    {
        $this->auth->authorize('hr.leave.request');
        $range = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        return response()->json(['data' => array_map(
            static fn ($e): array => [
                'leave_request_id' => $e->leaveRequestId,
                'employee_id' => $e->employeeId,
                'leave_type' => $e->leaveTypeCode,
                'starts_on' => $e->startsOn,
                'ends_on' => $e->endsOn,
                'days' => $e->days,
            ],
            $calendar->between($range['from'], $range['to'])
        )]);
    }
}
