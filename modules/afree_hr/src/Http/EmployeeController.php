<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Hr\Application\Employees\CreateEmployee;
use Afree\Hr\Application\Employees\EmployeeDirectory;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Employees\ListEmployees;
use Afree\Hr\Application\Employees\TerminateEmployee;
use Afree\Hr\Application\Employees\UpdateEmployee;
use Afree\Hr\Domain\EmployeeStatus;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Contrôleur mince : validation et réponses HTTP, les règles sont dans Application/Employees. */
final class EmployeeController
{
    use MapsHrErrors;

    public function index(Request $request, ListEmployees $listEmployees): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'status' => ['sometimes', 'string', Rule::in(EmployeeStatus::values())],
            'department' => ['sometimes', 'string', 'max:120'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listEmployees([
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'department' => is_string($input['department'] ?? null) ? $input['department'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        return $this->paginated($page, static fn (Employee $employee): array => $employee->toApiArray());
    }

    public function store(
        Request $request,
        CreateEmployee $createEmployee,
        OrganizationContext $organization,
        EmployeeRules $rules,
        EmployeeDirectory $directory,
    ): JsonResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($rules->forWrite(true));
        $employee = $this->mapErrors(static fn (): Employee => $createEmployee($input));

        return new JsonResponse(['data' => $this->payload($employee, $directory)], 201);
    }

    public function show(string $employee, EmployeeLookup $employees, EmployeeDirectory $directory): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Employee => $employees->get($employee));

        return new JsonResponse(['data' => $this->payload($found, $directory)]);
    }

    public function update(
        string $employee,
        Request $request,
        UpdateEmployee $updateEmployee,
        OrganizationContext $organization,
        EmployeeRules $rules,
        EmployeeDirectory $directory,
    ): JsonResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate($rules->forWrite(false));
        $updated = $this->mapErrors(static fn (): Employee => $updateEmployee($employee, $input));

        return new JsonResponse(['data' => $this->payload($updated, $directory)]);
    }

    public function terminate(string $employee, Request $request, TerminateEmployee $terminateEmployee, EmployeeDirectory $directory): JsonResponse
    {
        /** @var array{termination_date: string, reason?: string|null} $input */
        $input = $request->validate([
            'termination_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $terminated = $this->mapErrors(static fn (): Employee => $terminateEmployee($employee, $input['termination_date'], $input['reason'] ?? null));

        return new JsonResponse(['data' => $this->payload($terminated, $directory)]);
    }

    /** @return array<string, mixed> */
    private function payload(Employee $employee, EmployeeDirectory $directory): array
    {
        return [
            ...$employee->toApiArray(),
            'department_name' => $directory->departmentName($employee->department_id),
            'account' => $directory->account($employee->user_id),
            'children' => $employee->children()->get()->map->toApiArray()->all(),
        ];
    }
}
