<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Domain\Enums\ContractStatus;
use Afree\Hr\Domain\Enums\EmployeeStatus;
use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\Contract;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Security\HrAudit;
use Afree\Hr\Security\HrAuthorizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AddContract
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly HrAudit $audit)
    {
    }

    /** @param array<string, mixed> $data */
    public function handle(string $employeeId, array $data): Contract
    {
        $this->auth->authorize('hr.employee.update');

        return DB::transaction(function () use ($employeeId, $data): Contract {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employeeId);
            if ($employee->status === EmployeeStatus::Terminated) {
                throw HrException::alreadyTerminated();
            }

            // Un seul contrat actif : l'ancien se termine la veille du nouveau.
            $start = CarbonImmutable::parse($data['starts_on']);
            Contract::query()->where('employee_id', $employee->id)->where('status', ContractStatus::Active->value)
                ->update(['status' => ContractStatus::Ended->value, 'ends_on' => $start->subDay()->toDateString()]);

            $contract = Contract::create([
                'organization_id' => $employee->organization_id,
                'employee_id' => $employee->id,
                'type' => $data['type'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'] ?? null,
                'base_salary' => number_format((float) $data['base_salary'], 2, '.', ''),
                'currency' => $data['currency'] ?? config('hr.default_currency', 'XAF'),
                'status' => ContractStatus::Active,
                'created_by' => EventSupport::actorId(),
            ]);

            $this->audit->record('hr.contract.created', ['employee_id' => $employee->id, 'contract_id' => $contract->id]);

            return $contract;
        });
    }
}
