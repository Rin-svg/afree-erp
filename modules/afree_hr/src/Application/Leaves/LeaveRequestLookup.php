<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveRequestNotFound;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\LeaveRequest;

final class LeaveRequestLookup
{
    public function get(string $leaveRequestId): LeaveRequest
    {
        $leaveRequest = LeaveRequest::query()->with('leaveType')->find($leaveRequestId);

        if (! $leaveRequest instanceof LeaveRequest) {
            throw LeaveRequestNotFound::withId($leaveRequestId);
        }

        return $leaveRequest;
    }

    /** La demande est verrouillée et doit encore être en attente. */
    public function getPending(string $leaveRequestId): LeaveRequest
    {
        $leaveRequest = $this->get($leaveRequestId);
        LeaveRequest::query()->whereKey($leaveRequest->id)->lockForUpdate()->first();
        $leaveRequest->refresh();

        if ($leaveRequest->status !== LeaveStatus::Pending->value) {
            throw LeaveConflict::notPending($leaveRequest->status);
        }

        return $leaveRequest;
    }
}
