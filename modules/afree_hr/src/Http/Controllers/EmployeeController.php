<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Application\CreateEmployee;
use Afree\Hr\Application\TerminateEmployee;
use Afree\Hr\Application\UpdateEmployee;
use Afree\Hr\Http\Requests\StoreEmployeeRequest;
use Afree\Hr\Http\Requests\TerminateEmployeeRequest;
use Afree\Hr\Http\Requests\UpdateEmployeeRequest;
use Afree\Hr\Http\Resources\EmployeeResource;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class EmployeeController
{
    public function __construct(private readonly CurrentEmployee $current, private readonly HrAudit $audit)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->visible()->with('jobPosition')->orderBy('last_name');

        if ($status = $request->input('filter.status')) {
            $query->where('status', $status);
        }
        if ($term = $request->input('filter.q')) {
            $query->where(static function (Builder $q) use ($term): void {
                $q->where('last_name', 'like', "%{$term}%")->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', "%{$term}%");
            });
        }

        return EmployeeResource::collection($query->paginate($this->perPage($request)));
    }

    public function store(StoreEmployeeRequest $request, CreateEmployee $createEmployee): JsonResponse
    {
        $employee = $createEmployee->handle($request->validated());

        return (new EmployeeResource($employee))->response()->setStatusCode(201)
            ->header('Location', route('hr.employees.show', $employee->id));
    }

    public function show(string $employee): EmployeeResource
    {
        $found = $this->visible()->with('jobPosition')->findOrFail($employee);
        $this->audit->record('hr.employee.viewed', ['employee_id' => $found->id]);

        return new EmployeeResource($found);
    }

    public function update(UpdateEmployeeRequest $request, string $employee, UpdateEmployee $updateEmployee): EmployeeResource
    {
        return new EmployeeResource($updateEmployee->handle($employee, $request->validated()));
    }

    public function terminate(TerminateEmployeeRequest $request, string $employee, TerminateEmployee $terminateEmployee): EmployeeResource
    {
        return new EmployeeResource($terminateEmployee->handle($employee, $request->validated('terminated_on')));
    }

    /** Sans hr.employee.read, un employé ne voit que son propre dossier. */
    private function visible(): Builder
    {
        $query = Employee::query();

        return Gate::allows('hr.employee.read') ? $query : $query->whereKey($this->current->require()->id);
    }

    private function perPage(Request $request): int
    {
        return max(1, min((int) config('hr.per_page.max', 100), (int) $request->query('per_page', (int) config('hr.per_page.default', 25))));
    }
}
