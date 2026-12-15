<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListLeaveRequests
{
    /**
     * @param  array{employee_id?: string|null, status?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, LeaveRequest>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        return LeaveRequest::query()
            ->with('leaveType')
            ->when(($filters['employee_id'] ?? null) !== null, static fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when(($filters['status'] ?? null) !== null, static fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('start_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 50);
    }
}
