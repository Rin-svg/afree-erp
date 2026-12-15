<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Attendance;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Domain\AttendanceInvalid;
use Afree\Hr\Domain\AttendanceStatus;
use Afree\Hr\Infrastructure\Attendance;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Saisit la présence d'un employé pour un jour. Une seule ligne par jour :
 * une nouvelle saisie remplace la précédente.
 */
final class AttendanceRegister
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
        private readonly EmployeeLookup $employees,
    ) {}

    /** @param array{employee_id: string, work_date: string, status: string, check_in?: string|null, check_out?: string|null, note?: string|null} $input */
    public function __invoke(array $input): Attendance
    {
        return $this->database->transaction(function () use ($input): Attendance {
            $employee = $this->employees->get($input['employee_id']);
            $workDate = $input['work_date'];

            $this->assertWithinEmployment($employee, $workDate);

            $checkIn = $input['check_in'] ?? null;
            $checkOut = $input['check_out'] ?? null;
            $this->assertHours($input['status'], $checkIn, $checkOut);

            $attendance = Attendance::query()
                ->where('employee_id', $employee->id)
                ->where('work_date', $workDate)
                ->first() ?? new Attendance(['employee_id' => $employee->id, 'work_date' => $workDate]);

            $before = $attendance->exists ? $attendance->only(['status', 'check_in', 'check_out']) : null;
            $attendance->fill([
                'status' => $input['status'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'note' => $input['note'] ?? null,
            ])->save();

            $this->audit->record('hr.attendance.recorded', 'hr_attendance', $attendance->id, [
                'before' => $before,
                'after' => $attendance->only(['employee_id', 'work_date', 'status', 'check_in', 'check_out']),
            ]);

            return $attendance;
        });
    }

    private function assertWithinEmployment(Employee $employee, string $workDate): void
    {
        if ($workDate > Carbon::today()->toDateString()) {
            throw AttendanceInvalid::futureDate();
        }

        $lastDay = $employee->termination_date === null ? null : Employee::day($employee->termination_date);
        if ($workDate < Employee::day($employee->hire_date) || ($lastDay !== null && $workDate > $lastDay)) {
            throw AttendanceInvalid::outsideContract();
        }
    }

    private function assertHours(string $status, ?string $checkIn, ?string $checkOut): void
    {
        if ($status === AttendanceStatus::Absent->value && ($checkIn !== null || $checkOut !== null)) {
            throw AttendanceInvalid::hoursForAbsence();
        }

        if ($checkIn !== null && $checkOut !== null && Attendance::minutes($checkOut) <= Attendance::minutes($checkIn)) {
            throw AttendanceInvalid::checkOutBeforeCheckIn();
        }
    }
}
