<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Contracts\Events\LeaveApproved;
use Afree\Hr\Contracts\Events\LeaveRequested;
use Afree\Hr\Domain\Enums\EmployeeStatus;
use Afree\Hr\Domain\Enums\LeaveStatus;
use Afree\Hr\Domain\HrException;
use Afree\Hr\Domain\WorkingDays;
use Afree\Hr\Infrastructure\Models\LeaveBalance;
use Afree\Hr\Infrastructure\Models\LeaveRequest;
use Afree\Hr\Infrastructure\Models\LeaveType;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAuthorizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class RequestLeave
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly CurrentEmployee $current)
    {
    }

    /** @param array{leave_type_id: string, starts_on: string, ends_on: string, reason?: ?string} $data */
    public function handle(array $data): LeaveRequest
    {
        $this->auth->authorize('hr.leave.request');
        $employee = $this->current->require();
        if ($employee->status === EmployeeStatus::Terminated) {
            throw HrException::alreadyTerminated();
        }

        $from = CarbonImmutable::parse($data['starts_on']);
        $to = CarbonImmutable::parse($data['ends_on']);
        if ($to->lt($from)) {
            throw HrException::invalidPeriod();
        }
        if ($from->year !== $to->year) {
            throw HrException::crossYearLeave();
        }
        $days = (float) WorkingDays::between($from, $to, config('hr.fixed_holidays', []));
        if ($days <= 0.0) {
            throw HrException::invalidPeriod();
        }

        return DB::transaction(function () use ($data, $employee, $from, $to, $days): LeaveRequest {
            $type = LeaveType::query()->findOrFail($data['leave_type_id']);

            $overlap = LeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->whereIn('status', [LeaveStatus::Pending->value, LeaveStatus::Approved->value])
                ->whereDate('starts_on', '<=', $to->toDateString())
                ->whereDate('ends_on', '>=', $from->toDateString())
                ->exists();
            if ($overlap) {
                throw HrException::leaveOverlap();
            }

            $balance = null;
            if ($type->isTracked()) {
                $balance = LeaveBalance::query()
                    ->where('employee_id', $employee->id)->where('leave_type_id', $type->id)->where('year', $from->year)
                    ->lockForUpdate()->first();

                $pending = (float) LeaveRequest::query()
                    ->where('employee_id', $employee->id)->where('leave_type_id', $type->id)
                    ->where('status', LeaveStatus::Pending->value)->whereYear('starts_on', $from->year)->sum('days');

                $available = $balance === null ? 0.0 : $balance->remaining() - $pending;
                if ($days > $available) {
                    throw HrException::insufficientLeaveBalance(max($available, 0.0), $days);
                }
            }

            $autoApprove = ! $type->requires_approval;
            $request = LeaveRequest::create([
                'organization_id' => $employee->organization_id,
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => $from->toDateString(),
                'ends_on' => $to->toDateString(),
                'days' => $days,
                'reason' => $data['reason'] ?? null,
                'status' => $autoApprove ? LeaveStatus::Approved : LeaveStatus::Pending,
                'decided_at' => $autoApprove ? now() : null,
                'created_by' => EventSupport::actorId(),
            ]);

            $org = (string) $employee->organization_id;
            $meta = [EventSupport::id(), EventSupport::now(), $org, EventSupport::correlationId()];

            if ($autoApprove) {
                $balance?->update(['used' => $balance->used + $days]);
                EventSupport::publishAfterCommit(new LeaveApproved(...$meta, ...[
                    $request->id, $employee->id, $type->code, $from->toDateString(), $to->toDateString(), $days, null,
                ]));
            } else {
                EventSupport::publishAfterCommit(new LeaveRequested(...$meta, ...[
                    $request->id, $employee->id, $type->code, $from->toDateString(), $to->toDateString(), $days,
                ]));
            }

            return $request->load('leaveType');
        });
    }
}
