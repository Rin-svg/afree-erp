<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Attendance;

use Afree\Hr\Infrastructure\Attendance;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListAttendances
{
    /**
     * @param  array{employee_id?: string|null, from?: string|null, to?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        return Attendance::query()
            ->when(($filters['employee_id'] ?? null) !== null, static fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when(($filters['from'] ?? null) !== null, static fn ($query) => $query->where('work_date', '>=', $filters['from']))
            ->when(($filters['to'] ?? null) !== null, static fn ($query) => $query->where('work_date', '<=', $filters['to']))
            ->orderBy('work_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 100);
    }
}
