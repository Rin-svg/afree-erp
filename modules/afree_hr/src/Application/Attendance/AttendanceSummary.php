<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Attendance;

use Afree\Hr\Domain\AttendanceStatus;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Domain\WorkingDays;
use Afree\Hr\Infrastructure\Attendance;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use DateTimeImmutable;

/**
 * Récapitulatif d'un mois pour un employé : jours ouvrés de sa période
 * d'emploi, présences, absences, congés validés et heures travaillées.
 */
final class AttendanceSummary
{
    /** @return array<string, string|int> */
    public function of(Employee $employee, string $month): array
    {
        $first = new DateTimeImmutable($month.'-01');
        $last = $first->modify('last day of this month')->format('Y-m-d');

        $from = max($first->format('Y-m-d'), Employee::day($employee->hire_date));
        $to = $employee->termination_date === null
            ? $last
            : min($last, Employee::day($employee->termination_date));

        $workingDays = $from > $to ? 0 : WorkingDays::between($from, $to);

        $attendances = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$first->format('Y-m-d'), $last])
            ->get();

        $present = $attendances->where('status', AttendanceStatus::Present->value)->count();
        $absent = $attendances->where('status', AttendanceStatus::Absent->value)->count();
        $minutes = $attendances->sum(static fn (Attendance $attendance): int => $attendance->workedMinutes());

        $leaveDays = $from > $to ? 0 : $this->approvedLeaveDays($employee, $from, $to);

        return [
            'employee_id' => $employee->id,
            'month' => $month,
            'working_days' => $workingDays,
            'present_days' => $present,
            'absent_days' => $absent,
            'approved_leave_days' => $leaveDays,
            'unrecorded_days' => max(0, $workingDays - $present - $absent - $leaveDays),
            'worked_hours' => number_format($minutes / 60, 2, '.', ''),
        ];
    }

    private function approvedLeaveDays(Employee $employee, string $from, string $to): int
    {
        $leaves = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveStatus::Approved->value)
            ->where('start_date', '<=', $to)
            ->where('end_date', '>=', $from)
            ->get();

        $days = 0;
        foreach ($leaves as $leave) {
            $days += WorkingDays::between(
                max(Employee::day($leave->start_date), $from),
                min(Employee::day($leave->end_date), $to),
            );
        }

        return $days;
    }
}
