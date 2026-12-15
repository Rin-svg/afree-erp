<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Application\RecordAttendance;
use Afree\Hr\Http\Resources\AttendanceResource;
use Afree\Hr\Infrastructure\Models\AttendanceRecord;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AttendanceController
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly CurrentEmployee $current)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = AttendanceRecord::query()->orderByDesc('check_in_at');

        if ($this->auth->allows('hr.attendance.read')) {
            if ($employeeId = $request->query('employee_id')) {
                $query->where('employee_id', $employeeId);
            }
        } else {
            $query->where('employee_id', $this->current->require()->id);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('work_on', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('work_on', '<=', $to);
        }

        return AttendanceResource::collection($query->paginate(max(1, min(100, (int) $request->query('per_page', 25)))));
    }

    public function checkIn(RecordAttendance $attendance): JsonResponse
    {
        return (new AttendanceResource($attendance->checkIn()))->response()->setStatusCode(201);
    }

    public function checkOut(RecordAttendance $attendance): AttendanceResource
    {
        return new AttendanceResource($attendance->checkOut());
    }
}
