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
    /** @return list<array{leave_type: string, name: string, year: int, allowance: string|null, approved: string, pending: string, remaining: string|null}> */
    public function all(Employee $employee, int $year): array
    {
        return LeaveType::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(fn (LeaveType $leaveType): array => $this->of($employee, $leaveType, $year))
            ->all();
    }

    /** @return array{leave_type: string, name: string, year: int, allowance: string|null, approved: string, pending: string, remaining: string|null} */
    public function of(Employee $employee, LeaveType $leaveType, int $year): array
    {
        $approved = $this->days($employee, $leaveType, $year, LeaveStatus::Approved);
        $pending = $this->days($employee, $leaveType, $year, LeaveStatus::Pending);
        $allowance = $leaveType->annual_allowance;

        return [
            'leave_type' => $leaveType->code,
            'name' => $leaveType->name,
            'year' => $year,
            'allowance' => $allowance,
            'approved' => self::decimal($approved),
            'pending' => self::decimal($pending),
            'remaining' => $allowance === null ? null : self::decimal((float) $allowance - $approved - $pending),
        ];
    }

    private function days(Employee $employee, LeaveType $leaveType, int $year, LeaveStatus $status): float
    {
        return (float) LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('status', $status->value)
            ->whereBetween('start_date', [$year.'-01-01', $year.'-12-31'])
            ->sum('days');
    }

    private static function decimal(float $days): string
    {
        return number_format($days, 1, '.', '');
    }
}
