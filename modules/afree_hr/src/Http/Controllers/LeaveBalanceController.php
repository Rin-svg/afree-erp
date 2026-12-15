<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Http\Requests\UpdateLeaveBalanceRequest;
use Afree\Hr\Http\Resources\LeaveBalanceResource;
use Afree\Hr\Infrastructure\Models\LeaveBalance;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class LeaveBalanceController
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly CurrentEmployee $current)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = LeaveBalance::query()->orderByDesc('year');

        if (Gate::allows('hr.employee.read')) {
            if ($employeeId = $request->query('employee_id')) {
                $query->where('employee_id', $employeeId);
            }
        } else {
            $query->where('employee_id', $this->current->require()->id);
        }
        if ($year = $request->query('year')) {
            $query->where('year', (int) $year);
        }

        return LeaveBalanceResource::collection($query->get());
    }

    public function update(UpdateLeaveBalanceRequest $request, string $balance): LeaveBalanceResource
    {
        $this->auth->authorize('hr.employee.update');
        $model = LeaveBalance::query()->findOrFail($balance);

        if ((float) $request->validated('allocated') < $model->used) {
            throw ValidationException::withMessages(['allocated' => [__('hr::errors.allocated_below_used')]]);
        }
        $model->update(['allocated' => $request->validated('allocated')]);

        return new LeaveBalanceResource($model);
    }
}
