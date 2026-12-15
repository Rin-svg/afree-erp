<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Attendance;

use Afree\Hr\Infrastructure\Attendance;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Liste les présences, filtrées par employé et par période. */
final class SearchAttendances
{
    /**
     * @param  array{employee_id?: string|null, from?: string|null, to?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        return Attendance::query()
            ->when(isset($filters['employee_id']), static fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when(isset($filters['from']), static fn ($query) => $query->where('work_date', '>=', $filters['from']))
            ->when(isset($filters['to']), static fn ($query) => $query->where('work_date', '<=', $filters['to']))
            ->orderBy('work_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 100);
    }
}
