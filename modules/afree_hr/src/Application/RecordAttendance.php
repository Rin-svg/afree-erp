<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\AttendanceRecord;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Support\Facades\DB;

/** Pointage simple : arrivée puis départ. */
final class RecordAttendance
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly CurrentEmployee $current)
    {
    }

    public function checkIn(): AttendanceRecord
    {
        $this->auth->authorize('hr.attendance.record');
        $employee = $this->current->require();

        return DB::transaction(function () use ($employee): AttendanceRecord {
            $open = AttendanceRecord::query()->where('employee_id', $employee->id)->whereNull('check_out_at')->exists();
            if ($open) {
                throw HrException::alreadyCheckedIn();
            }

            return AttendanceRecord::create([
                'organization_id' => $employee->organization_id,
                'employee_id' => $employee->id,
                'work_on' => now()->toDateString(),
                'check_in_at' => now(),
                'created_by' => EventSupport::actorId(),
            ]);
        });
    }

    public function checkOut(): AttendanceRecord
    {
        $this->auth->authorize('hr.attendance.record');
        $employee = $this->current->require();

        return DB::transaction(function () use ($employee): AttendanceRecord {
            $record = AttendanceRecord::query()->where('employee_id', $employee->id)->whereNull('check_out_at')
                ->latest('check_in_at')->lockForUpdate()->first() ?? throw HrException::notCheckedIn();

            $record->update(['check_out_at' => now(), 'updated_by' => EventSupport::actorId()]);

            return $record;
        });
    }
}
