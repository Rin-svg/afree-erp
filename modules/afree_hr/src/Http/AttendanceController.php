<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Hr\Application\Attendance\AttendanceSummary;
use Afree\Hr\Application\Attendance\ListAttendances;
use Afree\Hr\Application\Attendance\RecordAttendance;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Domain\AttendanceStatus;
use Afree\Hr\Infrastructure\Attendance;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class AttendanceController
{
    use MapsHrErrors;

    public function index(Request $request, ListAttendances $listAttendances): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'employee_id' => ['sometimes', 'uuid'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:200'],
        ]);

        $page = $listAttendances([
            'employee_id' => is_string($input['employee_id'] ?? null) ? $input['employee_id'] : null,
            'from' => is_string($input['from'] ?? null) ? $input['from'] : null,
            'to' => is_string($input['to'] ?? null) ? $input['to'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        return $this->paginated($page, static fn (Attendance $attendance): array => $attendance->toApiArray());
    }

    public function store(Request $request, RecordAttendance $recordAttendance): JsonResponse
    {
        /** @var array{employee_id: string, work_date: string, status: string, check_in?: string|null, check_out?: string|null, note?: string|null} $input */
        $input = $request->validate([
            'employee_id' => ['required', 'uuid'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'string', Rule::in(AttendanceStatus::values())],
            'check_in' => ['sometimes', 'nullable', 'date_format:H:i'],
            'check_out' => ['sometimes', 'nullable', 'date_format:H:i'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $attendance = $this->mapErrors(static fn (): Attendance => $recordAttendance($input), fromBody: true);

        return new JsonResponse(['data' => $attendance->toApiArray()], 201);
    }

    public function summary(string $employee, Request $request, EmployeeLookup $employees, AttendanceSummary $summary): JsonResponse
    {
        /** @var array{month?: string} $input */
        $input = $request->validate(['month' => ['sometimes', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $month = $input['month'] ?? Carbon::today()->format('Y-m');
        $found = $this->mapErrors(static fn (): Employee => $employees->get($employee));

        return new JsonResponse(['data' => $summary->of($found, $month)]);
    }
}
