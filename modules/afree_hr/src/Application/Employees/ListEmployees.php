<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Hr\Infrastructure\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Liste les employés, triés par nom puis prénom (ordre stable entre deux pages). */
final class ListEmployees
{
    /**
     * @param  array{q?: string|null, status?: string|null, department?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Employee>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = Employee::query();

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['department'] ?? null) !== null) {
            $query->where('department', $filters['department']);
        }

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            // « ! » comme caractère d'échappement : avec « \ », le pilote PDO de PostgreSQL
            // prend le reste de la requête pour du texte et perd les paramètres suivants.
            $escaped = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
            $query->where(static function ($search) use ($escaped): void {
                $search->whereRaw("LOWER(last_name) LIKE ? ESCAPE '!'", [$escaped])
                    ->orWhereRaw("LOWER(first_name) LIKE ? ESCAPE '!'", [$escaped])
                    ->orWhereRaw("LOWER(matricule) LIKE ? ESCAPE '!'", [$escaped]);
            });
        }

        return $query->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate($filters['per_page'] ?? 50);
    }
}
