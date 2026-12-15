<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use Afree\Hr\Infrastructure\LeaveType;

/**
 * Solde de congés d'un employé sur une année civile :
 * droit annuel - jours validés - jours en attente.
 */
final class LeaveBalance
{
    /** @return array{leave_type: string, name: string, year: int, allowance: string|null, approved: string, pending: string, remaining: string|null} */
    public function of(Employee $employee, LeaveType $leaveType, int $year, ?string $ignoreRequestId = null): array
    {
        $approved = $this->sum($employee, $leaveType, $year, LeaveStatus::Approved, $ignoreRequestId);
        $pending = $this->sum($employee, $leaveType, $year, LeaveStatus::Pending, $ignoreRequestId);
        $allowance = $leaveType->annual_allowance;

        return [
            'leave_type' => $leaveType->code,
            'name' => $leaveType->name,
            'year' => $year,
            'allowance' => $allowance,
            'approved' => self::format($approved),
            'pending' => self::format($pending),
            'remaining' => $allowance === null ? null : self::format((float) $allowance - $approved - $pending),
        ];
    }

    /** @return list<array{leave_type: string, name: string, year: int, allowance: string|null, approved: string, pending: string, remaining: string|null}> */
    public function all(Employee $employee, int $year): array
    {
        $balances = [];
        foreach (LeaveType::query()->where('is_active', true)->orderBy('code')->get() as $leaveType) {
            $balances[] = $this->of($employee, $leaveType, $year);
        }

        return $balances;
    }

    private function sum(Employee $employee, LeaveType $leaveType, int $year, LeaveStatus $status, ?string $ignoreRequestId): float
    {
        return (float) LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('status', $status->value)
            ->whereBetween('start_date', [$year.'-01-01', $year.'-12-31'])
            ->when($ignoreRequestId !== null, static fn ($query) => $query->whereKeyNot($ignoreRequestId))
            ->sum('days');
    }

    private static function format(float $days): string
    {
        return number_format($days, 1, '.', '');
    }
}
