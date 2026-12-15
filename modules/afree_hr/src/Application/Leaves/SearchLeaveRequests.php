<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Liste les demandes de congé, filtrées par employé et par statut. */
final class SearchLeaveRequests
{
    /**
     * @param  array{employee_id?: string|null, status?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, LeaveRequest>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        return LeaveRequest::query()
            ->with('leaveType')
            ->when(isset($filters['employee_id']), static fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when(isset($filters['status']), static fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('start_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 50);
    }
}
