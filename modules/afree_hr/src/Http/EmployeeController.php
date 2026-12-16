<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Hr\Application\Employees\CreateEmployee;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Employees\ListEmployees;
use Afree\Hr\Application\Employees\TerminateEmployee;
use Afree\Hr\Application\Employees\UpdateEmployee;
use Afree\Hr\Domain\ContractType;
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

    public function store(Request $request, CreateEmployee $createEmployee, OrganizationContext $organization): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true, organizationId: $organization->require()));
        $employee = $this->mapErrors(static fn (): Employee => $createEmployee($input));

        return new JsonResponse(['data' => $employee->toApiArray()], 201);
    }

    public function show(string $employee, EmployeeLookup $employees): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Employee => $employees->get($employee));

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function update(string $employee, Request $request, UpdateEmployee $updateEmployee, OrganizationContext $organization): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false, organizationId: $organization->require()));
        $updated = $this->mapErrors(static fn (): Employee => $updateEmployee($employee, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function terminate(string $employee, Request $request, TerminateEmployee $terminateEmployee): JsonResponse
    {
        /** @var array{termination_date: string, reason?: string|null} $input */
        $input = $request->validate([
            'termination_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $terminated = $this->mapErrors(static fn (): Employee => $terminateEmployee($employee, $input['termination_date'], $input['reason'] ?? null));

        return new JsonResponse(['data' => $terminated->toApiArray()]);
    }

    /** @return array<string, list<mixed>> */
    private function rules(bool $required, string $organizationId): array
    {
        $mandatory = $required ? ['required'] : ['sometimes', 'required'];

        return [
            'matricule' => [...$mandatory, 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9_\/-]*$/'],
            'first_name' => [...$mandatory, 'string', 'max:120'],
            'last_name' => [...$mandatory, 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'department' => ['sometimes', 'nullable', 'string', 'max:120'],
            'department_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'hire_date' => [...$mandatory, 'date_format:Y-m-d'],
            'contract_type' => [...$mandatory, 'string', Rule::in(ContractType::values())],
            // Compte utilisateur lié (facultatif), forcément dans la même organisation.
            'user_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('base_users', 'id')->where('organization_id', $organizationId)],
        ];
    }
}
