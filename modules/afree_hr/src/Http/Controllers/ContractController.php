<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Application\AddContract;
use Afree\Hr\Http\Requests\StoreContractRequest;
use Afree\Hr\Http\Resources\ContractResource;
use Afree\Hr\Infrastructure\Models\Contract;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Security\HrAudit;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class ContractController
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly HrAudit $audit)
    {
    }

    public function index(string $employee): AnonymousResourceCollection
    {
        $this->auth->authorize('hr.contract.read');
        Employee::query()->findOrFail($employee);

        if (Gate::allows('hr.salary.read')) {
            $this->audit->record('hr.salary.viewed', ['employee_id' => $employee]);
        }

        return ContractResource::collection(
            Contract::query()->where('employee_id', $employee)->orderByDesc('starts_on')->get()
        );
    }

    public function store(StoreContractRequest $request, string $employee, AddContract $addContract): JsonResponse
    {
        return (new ContractResource($addContract->handle($employee, $request->validated())))
            ->response()->setStatusCode(201);
    }
}
