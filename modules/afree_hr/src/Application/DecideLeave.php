<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Contracts\Events\LeaveApproved;
use Afree\Hr\Contracts\Events\LeaveRejected;
use Afree\Hr\Domain\Enums\LeaveStatus;
use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\LeaveBalance;
use Afree\Hr\Infrastructure\Models\LeaveRequest;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAudit;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Support\Facades\DB;

/** Validation (approbation ou rejet) d'une demande de congé par un manager ou un responsable RH. */
final class DecideLeave
{
    public function __construct(
        private readonly HrAuthorizer $auth,
        private readonly CurrentEmployee $current,
        private readonly HrAudit $audit,
    ) {
    }

    public function handle(string $leaveRequestId, bool $approve, ?string $note = null): LeaveRequest
    {
        $this->auth->authorize('hr.leave.approve');
        $approver = $this->current->require();

        return DB::transaction(function () use ($leaveRequestId, $approve, $note, $approver): LeaveRequest {
            $request = LeaveRequest::query()->with(['employee', 'leaveType'])->lockForUpdate()->findOrFail($leaveRequestId);

            $target = $approve ? LeaveStatus::Approved : LeaveStatus::Rejected;
            if (! $request->status->canTransitionTo($target)) {
                throw HrException::invalidLeaveTransition();
            }
            if ($request->employee_id === $approver->id) {
                throw HrException::cannotApproveOwnLeave();
            }
            if (! $this->auth->allows('hr.leave.approve_all') && $request->employee->manager_id !== $approver->id) {
                throw HrException::notTeamManager();
            }

            if ($approve && $request->leaveType->isTracked()) {
                $balance = LeaveBalance::query()
                    ->where('employee_id', $request->employee_id)->where('leave_type_id', $request->leave_type_id)
                    ->where('year', $request->starts_on->year)->lockForUpdate()->first();
                $remaining = $balance?->remaining() ?? 0.0;
                if ($request->days > $remaining) {
                    throw HrException::insufficientLeaveBalance($remaining, $request->days);
                }
                $balance->update(['used' => $balance->used + $request->days]);
            }

            $request->update([
                'status' => $target,
                'decided_by' => $approver->id,
                'decided_at' => now(),
                'decision_note' => $note,
                'updated_by' => EventSupport::actorId(),
            ]);

            $this->audit->record($approve ? 'hr.leave.approved' : 'hr.leave.rejected', [
                'leave_request_id' => $request->id, 'employee_id' => $request->employee_id,
            ]);

            $meta = [EventSupport::id(), EventSupport::now(), (string) $request->organization_id, EventSupport::correlationId()];
            EventSupport::publishAfterCommit($approve
                ? new LeaveApproved(...$meta, ...[
                    $request->id, $request->employee_id, $request->leaveType->code,
                    $request->starts_on->toDateString(), $request->ends_on->toDateString(), $request->days, $approver->id,
                ])
                : new LeaveRejected(...$meta, ...[$request->id, $request->employee_id, $request->leaveType->code, $note]));

            return $request;
        });
    }
}
