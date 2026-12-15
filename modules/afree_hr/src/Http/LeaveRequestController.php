<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Leaves\CancelLeave;
use Afree\Hr\Application\Leaves\DecideLeave;
use Afree\Hr\Application\Leaves\LeaveBalance;
use Afree\Hr\Application\Leaves\LeaveRequestLookup;
use Afree\Hr\Application\Leaves\ListLeaveRequests;
use Afree\Hr\Application\Leaves\RequestLeave;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class LeaveRequestController
{
    use MapsHrErrors;

    public function index(Request $request, ListLeaveRequests $listLeaveRequests): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'employee_id' => ['sometimes', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in(LeaveStatus::values())],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listLeaveRequests([
            'employee_id' => is_string($input['employee_id'] ?? null) ? $input['employee_id'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        return $this->paginated($page, static fn (LeaveRequest $leaveRequest): array => $leaveRequest->toApiArray());
    }

    public function store(Request $request, RequestLeave $requestLeave): JsonResponse
    {
        /** @var array{employee_id: string, leave_type_id: string, start_date: string, end_date: string, reason?: string|null} $input */
        $input = $request->validate([
            'employee_id' => ['required', 'uuid'],
            'leave_type_id' => ['required', 'uuid'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $userId = $this->userId($request);
        $leaveRequest = $this->mapErrors(static fn (): LeaveRequest => $requestLeave($input, $userId), fromBody: true);

        return new JsonResponse(['data' => $leaveRequest->toApiArray()], 201);
    }

    public function show(string $leaveRequest, LeaveRequestLookup $requests): JsonResponse
    {
        $found = $this->mapErrors(static fn (): LeaveRequest => $requests->get($leaveRequest));

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function approve(string $leaveRequest, Request $request, DecideLeave $decideLeave): JsonResponse
    {
        $comment = $this->comment($request);
        $userId = $this->userId($request);
        $decided = $this->mapErrors(static fn (): LeaveRequest => $decideLeave->approve($leaveRequest, $userId, $comment));

        return new JsonResponse(['data' => $decided->toApiArray()]);
    }

    public function reject(string $leaveRequest, Request $request, DecideLeave $decideLeave): JsonResponse
    {
        $comment = $this->comment($request);
        $userId = $this->userId($request);
        $decided = $this->mapErrors(static fn (): LeaveRequest => $decideLeave->reject($leaveRequest, $userId, $comment));

        return new JsonResponse(['data' => $decided->toApiArray()]);
    }

    public function cancel(string $leaveRequest, CancelLeave $cancelLeave): JsonResponse
    {
        $cancelled = $this->mapErrors(static fn (): LeaveRequest => $cancelLeave($leaveRequest));

        return new JsonResponse(['data' => $cancelled->toApiArray()]);
    }

    public function balances(string $employee, Request $request, EmployeeLookup $employees, LeaveBalance $balances): JsonResponse
    {
        /** @var array{year?: int|string} $input */
        $input = $request->validate(['year' => ['sometimes', 'integer', 'min:2000', 'max:2100']]);
        $year = isset($input['year']) ? (int) $input['year'] : Carbon::today()->year;
        $found = $this->mapErrors(static fn (): Employee => $employees->get($employee));

        return new JsonResponse(['data' => $balances->all($found, $year), 'meta' => ['year' => $year]]);
    }

    private function comment(Request $request): ?string
    {
        /** @var array{comment?: string|null} $input */
        $input = $request->validate(['comment' => ['sometimes', 'nullable', 'string', 'max:500']]);

        return $input['comment'] ?? null;
    }
}
