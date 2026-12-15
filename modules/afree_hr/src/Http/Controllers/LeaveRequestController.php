<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Application\CancelLeave;
use Afree\Hr\Application\DecideLeave;
use Afree\Hr\Application\RequestLeave;
use Afree\Hr\Http\Requests\DecideLeaveRequest;
use Afree\Hr\Http\Requests\StoreLeaveRequestRequest;
use Afree\Hr\Http\Resources\LeaveRequestResource;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Infrastructure\Models\LeaveRequest;
use Afree\Hr\Security\CurrentEmployee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class LeaveRequestController
{
    public function __construct(private readonly CurrentEmployee $current)
    {
    }

    /** RH : tout ; manager : son équipe + lui ; employé : ses propres demandes. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = LeaveRequest::query()->with(['employee', 'leaveType'])->latest();

        if (! Gate::allows('hr.leave.approve_all')) {
            $me = $this->current->require();
            $ids = [$me->id];
            if (Gate::allows('hr.leave.approve')) {
                $ids = array_merge($ids, Employee::query()->where('manager_id', $me->id)->pluck('id')->all());
            }
            $query->whereIn('employee_id', $ids);
        }
        if ($status = $request->input('filter.status')) {
            $query->where('status', $status);
        }

        return LeaveRequestResource::collection($query->paginate(max(1, min(100, (int) $request->query('per_page', 25)))));
    }

    public function store(StoreLeaveRequestRequest $request, RequestLeave $requestLeave): JsonResponse
    {
        return (new LeaveRequestResource($requestLeave->handle($request->validated())))->response()->setStatusCode(201);
    }

    public function approve(DecideLeaveRequest $request, string $leaveRequest, DecideLeave $decideLeave): LeaveRequestResource
    {
        return new LeaveRequestResource($decideLeave->handle($leaveRequest, true, $request->validated('note')));
    }

    public function reject(DecideLeaveRequest $request, string $leaveRequest, DecideLeave $decideLeave): LeaveRequestResource
    {
        return new LeaveRequestResource($decideLeave->handle($leaveRequest, false, $request->validated('note')));
    }

    public function cancel(string $leaveRequest, CancelLeave $cancelLeave): LeaveRequestResource
    {
        return new LeaveRequestResource($cancelLeave->handle($leaveRequest));
    }
}
