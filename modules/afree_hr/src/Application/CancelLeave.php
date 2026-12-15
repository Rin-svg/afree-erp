<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Domain\Enums\LeaveStatus;
use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\LeaveBalance;
use Afree\Hr\Infrastructure\Models\LeaveRequest;
use Afree\Hr\Security\CurrentEmployee;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Annulation par l'employé de sa propre demande (en attente ou approuvée) ; le solde est restitué. */
final class CancelLeave
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly CurrentEmployee $current)
    {
    }

    public function handle(string $leaveRequestId): LeaveRequest
    {
        $this->auth->authorize('hr.leave.request');
        $employee = $this->current->require();

        return DB::transaction(function () use ($leaveRequestId, $employee): LeaveRequest {
            $request = LeaveRequest::query()->with('leaveType')->lockForUpdate()->findOrFail($leaveRequestId);
            if ($request->employee_id !== $employee->id) {
                throw new AuthorizationException();
            }
            if (! $request->status->canTransitionTo(LeaveStatus::Cancelled)) {
                throw HrException::invalidLeaveTransition();
            }

            if ($request->status === LeaveStatus::Approved && $request->leaveType->isTracked()) {
                $balance = LeaveBalance::query()
                    ->where('employee_id', $employee->id)->where('leave_type_id', $request->leave_type_id)
                    ->where('year', $request->starts_on->year)->lockForUpdate()->first();
                $balance?->update(['used' => max(0.0, $balance->used - $request->days)]);
            }

            $request->update(['status' => LeaveStatus::Cancelled, 'updated_by' => EventSupport::actorId()]);

            return $request;
        });
    }
}
