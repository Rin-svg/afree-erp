<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Leaves\CancelLeaveRequest;
use Afree\Hr\Application\Leaves\DecideLeaveRequest;
use Afree\Hr\Application\Leaves\LeaveBalance;
use Afree\Hr\Application\Leaves\LeaveRequestFinder;
use Afree\Hr\Application\Leaves\SearchLeaveRequests;
use Afree\Hr\Application\Leaves\SubmitLeaveRequest;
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

    public function index(Request $request, SearchLeaveRequests $search): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'employee_id' => ['sometimes', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in(LeaveStatus::values())],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $search([
            'employee_id' => is_string($input['employee_id'] ?? null) ? $input['employee_id'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        return $this->paginated($page, static fn (LeaveRequest $leaveRequest): array => $leaveRequest->toApiArray());
    }

    public function store(Request $request, SubmitLeaveRequest $submit): JsonResponse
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
        $leaveRequest = $this->mapErrors(static fn (): LeaveRequest => $submit($input, $userId), fromBody: true);

        return new JsonResponse(['data' => $leaveRequest->toApiArray()], 201);
    }

    public function show(string $leaveRequest, LeaveRequestFinder $requests): JsonResponse
    {
        $found = $this->mapErrors(static fn (): LeaveRequest => $requests->find($leaveRequest));

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function approve(string $leaveRequest, Request $request, DecideLeaveRequest $decide): JsonResponse
    {
        $comment = $this->comment($request);
        $userId = $this->userId($request);
        $decided = $this->mapErrors(static fn (): LeaveRequest => $decide->approve($leaveRequest, $userId, $comment));

        return new JsonResponse(['data' => $decided->toApiArray()]);
    }

    public function reject(string $leaveRequest, Request $request, DecideLeaveRequest $decide): JsonResponse
    {
        $comment = $this->comment($request);
        $userId = $this->userId($request);
        $decided = $this->mapErrors(static fn (): LeaveRequest => $decide->reject($leaveRequest, $userId, $comment));

        return new JsonResponse(['data' => $decided->toApiArray()]);
    }

    public function cancel(string $leaveRequest, CancelLeaveRequest $cancel): JsonResponse
    {
        $cancelled = $this->mapErrors(static fn (): LeaveRequest => $cancel($leaveRequest));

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
